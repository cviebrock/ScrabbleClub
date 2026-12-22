<?php

namespace App\Http\Controllers\Admin;

use App\Actions\MatchGame;
use App\Actions\RecordGames;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GameRequest;
use App\Http\Requests\Admin\GamesRequest;
use App\Models\Bingo;
use App\Models\Game;
use App\Models\Player;
use App\Models\Word;
use App\Models\WordList;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class GameController extends Controller
{
    /**
     * Every night with games, and whether its ratings are up to date.
     */
    public function index(): View
    {
        $nights = Game::query()->toBase()
            ->selectRaw('date')
            ->selectRaw('count(distinct player_id) as players')
            ->selectRaw('count(*) filter (where matching_game_id is not null) / 2 as complete_games')
            ->selectRaw('count(*) filter (where matching_game_id is null) as unmatched_games')
            ->selectRaw('count(distinct player_id) filter (where matching_game_id is not null) as rated_players')
            ->groupBy('date')
            ->orderByDesc('date')
            ->get();

        $ratings = DB::table('ratings')
            ->selectRaw('date, count(*) as players, sum(games_played) as games_played')
            ->whereNotNull('date')
            ->groupBy('date')
            ->get()
            ->keyBy(fn (object $row): string => substr((string) $row->date, 0, 10));

        return view('admin.games.index', ['nights' => $nights, 'ratings' => $ratings]);
    }

    /**
     * One night: matched games (each pair shown once), games still waiting for a match, and bingos.
     */
    public function night(string $date): View
    {
        $night = $this->date($date);

        $games = fn (): Builder => Game::query()->with(['player', 'opponent'])->whereDate('date', $night);

        $matched = $games()->whereNotNull('matching_game_id')
            ->where(fn (Builder $query) => $query
                ->where('spread', '>', 0)
                ->orWhere(fn (Builder $tie) => $tie->where('spread', 0)->whereColumn('id', '<', 'matching_game_id')))
            ->orderByDesc('spread')->orderBy('id')
            ->get();

        $unmatched = $games()->whereNull('matching_game_id')->orderBy('id')->get();

        abort_if($matched->isEmpty() && $unmatched->isEmpty(), 404);

        return view('admin.games.night', [
            'date'      => $night,
            'matched'   => $matched,
            'unmatched' => $unmatched,
            'bingos'    => Bingo::query()->with('player')->whereDate('date', $night)->orderBy('id')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $date = $request->query('date') ?? $request->session()->get('games.date') ?? $this->defaultDate()->toDateString();

        return view('admin.games.create', [
            'date'             => $date,
            'players'          => $this->players(),
            'rows'             => 8,
            'bingoPlaceholder' => $this->bingoPlaceholder(),
        ]);
    }

    public function store(GamesRequest $request, RecordGames $recordGames): RedirectResponse
    {
        $player = $request->player();
        $date = $request->night();

        $result = $recordGames->handle($player, $date, $request->gameRows(), $request->bingoEntries());

        $request->session()->put('games.date', $date->toDateString());

        $message = "Saved {$result['games']} " . Str::plural('game', $result['games']) . " for {$player->full_name}";
        $waiting = $result['games'] - $result['matched'];
        $message .= " ({$result['matched']} matched" . ($waiting > 0 ? ", {$waiting} waiting for the other player's entry" : '') . ')';

        if ($result['bingos'] > 0) {
            $message .= " and {$result['bingos']} " . Str::plural('bingo', $result['bingos']);
            $message .= $result['phonies'] > 0 ? " ({$result['phonies']} not in the word list, so counted as phonies)" : '';
        }

        return redirect()->route('admin.games.create')->with('success', $message . '.');
    }

    public function edit(Game $game): View
    {
        return view('admin.games.edit', ['game' => $game, 'players' => $this->players()]);
    }

    /**
     * A matched game is one game stored twice, so a change is made to both rows and they stay
     * matched. An unmatched game is changed alone, then matched if its new details fit a waiting game.
     */
    public function update(GameRequest $request, Game $game, MatchGame $matchGame): RedirectResponse
    {
        $data = $request->validated();
        $wasMatched = $game->matching_game_id !== null;

        DB::transaction(function () use ($data, $game, $wasMatched, $matchGame): void {
            $game->update($data);

            if ($wasMatched) {
                Game::query()->findOrFail($game->matching_game_id)->update([
                    'date'           => $data['date'],
                    'player_id'      => $data['opponent_id'],
                    'opponent_id'    => $data['player_id'],
                    'player_score'   => $data['opponent_score'],
                    'opponent_score' => $data['player_score'],
                ]);
            } else {
                $matchGame->handle($game);
            }
        });

        $game->refresh();

        $message = $wasMatched
            ? 'Game updated for both players.'
            : ($game->matching_game_id === null ? 'Game updated. It is still waiting for a match.' : 'Game updated and matched with the other player’s entry.');

        return redirect()->route('admin.games.night', $game->date->toDateString())
            ->with('success', $message . ' Ratings from this night on may need recalculating.');
    }

    /**
     * Creates the other player's row of a game that was only entered once.
     */
    public function match(Game $game, MatchGame $matchGame): RedirectResponse
    {
        abort_if($game->matching_game_id !== null, 422, 'This game is already matched.');

        $matchGame->createMirror($game);

        return redirect()->route('admin.games.night', $game->date->toDateString())
            ->with('success', 'Match created. Ratings from this night on may need recalculating.');
    }

    /**
     * A matched game is deleted for both players.
     */
    public function destroy(Game $game): RedirectResponse
    {
        $date = $game->date;
        $wasMatched = $game->matching_game_id !== null;

        $game->deleteWithMatch();

        $message = $wasMatched ? 'Game deleted for both players.' : 'Game deleted.';
        $route = Game::query()->whereDate('date', $date)->exists()
            ? redirect()->route('admin.games.night', $date->toDateString())
            : redirect()->route('admin.games.index');

        return $route->with('success', $message . ' Ratings from this night on may need recalculating.');
    }

    /**
     * An example for the bingo box: three random bingo-length words from the word list in effect
     * currently in effect, with plausible scores.
     */
    private function bingoPlaceholder(): string
    {
        try {
            $list = WordList::current();
        } catch (RuntimeException) {
            return 'stoned 72, shelter, jumping 110';
        }

        return Word::query()->inList($list)
            ->whereRaw('char_length(word) between 7 and 8')
            ->inRandomOrder()
            ->limit(3)
            ->pluck('word')
            ->map(fn (string $word): string => $word . ' ' . random_int(60, 100))
            ->implode(', ');
    }

    /**
     * The meeting night: the most recent Thursday, or today if it is one.
     */
    private function defaultDate(): CarbonInterface
    {
        $today = CarbonImmutable::today();

        return $today->isThursday() ? $today : $today->previous(CarbonInterface::THURSDAY);
    }

    private function date(string $date): CarbonImmutable
    {
        $night = CarbonImmutable::createFromFormat('!Y-m-d', $date);

        return $night instanceof CarbonImmutable ? $night : abort(404);
    }

    /**
     * @return Collection<int, Player>
     */
    private function players(): Collection
    {
        return Player::query()->alphabetical()->get(['id', 'firstname', 'lastname']);
    }
}
