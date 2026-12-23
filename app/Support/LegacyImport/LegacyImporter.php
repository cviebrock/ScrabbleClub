<?php

namespace App\Support\LegacyImport;

use App\Models\Bingo;
use Illuminate\Support\Facades\DB;

/**
 * Copies the old data into the new schema inside one transaction, preserving ids.
 */
class LegacyImporter
{
    /** The old ratings table holds a row for a player that never existed; skipping it is expected. */
    private const array EXPECTED_MISSING_RATING_PLAYERS = [146];

    private const int CHUNK = 500;

    /** Tables owned by the legacy import, in the order they are wiped (CASCADE handles the rest). */
    private const string PLACEHOLDER_RATING_DATE = '1970-01-01';

    private const array OWNED_TABLES = ['ratings', 'bingos', 'games', 'news', 'resources', 'resource_groups', 'pages', 'players'];

    public const SOURCE_TABLES = ['players', 'games', 'bingos', 'news', 'pages', 'ratings', 'resourcegroups', 'resources'];

    private ImportReport $report;

    /** @var array<int, true> */
    private array $playerIds = [];

    /** @var array<int, int> Initial ratings recorded as placeholder rows, by player id. */
    private array $placeholderRatings = [];

    public function __construct(private readonly LegacyTransformer $transform = new LegacyTransformer) {}

    /**
     * @param  list<int>  $adminPlayerIds  Old player ids that become administrator users.
     */
    public function import(LegacySource $source, array $adminPlayerIds, bool $dryRun = false): ImportReport
    {
        $this->report = new ImportReport;
        $this->playerIds = [];
        $this->placeholderRatings = [];

        DB::beginTransaction();

        try {
            $this->wipe();
            $this->importPlayers($source);
            $this->importAdmins($source, $adminPlayerIds);
            $this->importGames($source);
            $this->importBingos($source);
            $this->importNews($source);
            $this->importPages($source);
            $this->importRatings($source);
            $this->importResources($source);
            $this->resetSequences();
            $this->verify($source);

            if ($dryRun || ! $this->report->passed()) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        return $this->report;
    }

    private function wipe(): void
    {
        DB::statement('TRUNCATE TABLE ' . implode(', ', self::OWNED_TABLES) . ' RESTART IDENTITY CASCADE');
    }

    private function importPlayers(LegacySource $source): void
    {
        $this->report->source('players', $source->count('players'));
        $seenEmails = [];
        $rows = [];

        foreach ($source->rows('players') as $row) {
            $player = $this->transform->player($row);

            if ($player['email'] !== null) {
                $key = mb_strtolower($player['email']);

                if (isset($seenEmails[$key])) {
                    $this->report->repaired('players', "Player {$player['id']} has the same email as player {$seenEmails[$key]}; email removed.");
                    $player['email'] = null;
                } else {
                    $seenEmails[$key] = $player['id'];
                }
            }

            $player['initial_rating'] = (int) config('scrabble.initial_rating');
            $this->playerIds[$player['id']] = true;
            $rows[] = $player;
        }

        $this->insert('players', $rows);
    }

    /**
     * Administrators are the chosen players plus every news author (the author foreign key needs a user).
     * Users are never wiped, and an existing user is never changed.
     *
     * @param  list<int>  $adminPlayerIds
     */
    private function importAdmins(LegacySource $source, array $adminPlayerIds): void
    {
        $ids = $adminPlayerIds;

        foreach ($source->rows('news') as $news) {
            $ids[] = (int) $news['author_id'];
        }

        $ids = array_values(array_unique($ids));
        $players = DB::table('players')->whereIn('id', $ids)->get()->keyBy('id');
        $created = 0;

        foreach ($ids as $id) {
            $player = $players[$id] ?? throw new LegacyImportException("Administrator or news author {$id} is not an imported player.");

            if ($player->email === null) {
                throw new LegacyImportException("Player {$id} ({$player->firstname} {$player->lastname}) must become an administrator but has no email address.");
            }

            $existing = DB::table('users')->where('id', $id)->orWhere('email', $player->email)->first();

            if ($existing !== null) {
                if ((int) $existing->id !== $id) {
                    throw new LegacyImportException("User {$existing->id} already has the email address of player {$id}; resolve this before importing.");
                }

                if ($existing->email !== $player->email) {
                    $this->report->repaired('users', "User {$id} already exists with a different email ({$existing->email}); left unchanged.");
                }

                continue;
            }

            DB::table('users')->insert([
                'id'         => $id,
                'name'       => trim("{$player->firstname} {$player->lastname}"),
                'email'      => $player->email,
                'password'   => $this->transform->unusablePassword(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $created++;
        }

        $this->report->source('users', count($ids));
        $this->report->imported('users', $created);
    }

    private function importGames(LegacySource $source): void
    {
        $this->report->source('games', $source->count('games'));

        /** @var array<int, array<string, mixed>> $games */
        $games = [];
        /** @var array<int, int|null> $legacyPartner */
        $legacyPartner = [];

        foreach ($source->rows('games') as $row) {
            try {
                $game = $this->transform->game($row);
            } catch (LegacyImportException) {
                $this->report->skipped('games', "Game {$row['id']} has no valid date.");

                continue;
            }

            if (! isset($this->playerIds[$game['player_id']]) || ! isset($this->playerIds[$game['opponent_id']])) {
                $this->report->skipped('games', "Game {$game['id']} refers to a player that does not exist.");

                continue;
            }

            if ((int) $row['spread'] !== $game['spread']) {
                $this->report->repaired('games', "Game {$game['id']} spread was {$row['spread']}; recalculated as {$game['spread']}.");
            }

            $games[$game['id']] = $game;
            $legacyPartner[$game['id']] = $this->transform->legacyMatchingGameId($row);
        }

        $this->insert('games', array_values($games));
        $this->pairGames($games, $legacyPartner);
    }

    /**
     * Each game must point at the mirror row from the other player's side, and that row at it.
     *
     * @param  array<int, array<string, mixed>>  $games
     * @param  array<int, int|null>  $legacyPartner
     */
    private function pairGames(array $games, array $legacyPartner): void
    {
        $byShape = [];

        foreach ($games as $id => $game) {
            $byShape[$this->shape($game['date'], $game['player_id'], $game['opponent_id'], $game['player_score'], $game['opponent_score'])][] = $id;
        }

        /** @var array<int, int> $partner */
        $partner = [];

        foreach ($games as $id => $game) {
            if (isset($partner[$id])) {
                continue;
            }

            $declared = $legacyPartner[$id];
            $mate = null;

            if ($declared === null) {
                continue;
            }

            if (isset($games[$declared]) && ! isset($partner[$declared]) && $legacyPartner[$declared] === $id) {
                $mate = $declared;
            } else {
                $mirror = $this->shape($game['date'], $game['opponent_id'], $game['player_id'], $game['opponent_score'], $game['player_score']);

                foreach ($byShape[$mirror] ?? [] as $candidate) {
                    if ($candidate !== $id && ! isset($partner[$candidate])) {
                        $mate = $candidate;

                        break;
                    }
                }

                $this->report->repaired('games', $mate === null
                    ? "Game {$id} pointed at game {$declared}, which is missing or does not point back; partner cleared."
                    : "Game {$id} was re-paired with game {$mate} (it pointed at {$declared}).");
            }

            if ($mate !== null) {
                $partner[$id] = $mate;
                $partner[$mate] = $id;
            }
        }

        foreach (array_chunk($partner, self::CHUNK, true) as $chunk) {
            $values = implode(',', array_fill(0, count($chunk), '(?::bigint, ?::bigint)'));
            $bindings = [];

            foreach ($chunk as $id => $mate) {
                array_push($bindings, $id, $mate);
            }

            DB::update("UPDATE games SET matching_game_id = v.mate FROM (VALUES {$values}) AS v(id, mate) WHERE games.id = v.id", $bindings);
        }
    }

    private function shape(string $date, int $player, int $opponent, int $playerScore, int $opponentScore): string
    {
        return "{$date}|{$player}|{$opponent}|{$playerScore}|{$opponentScore}";
    }

    private function importBingos(LegacySource $source): void
    {
        $this->report->source('bingos', $source->count('bingos'));
        $rows = [];

        foreach ($source->rows('bingos') as $row) {
            try {
                $bingo = $this->transform->bingo($row);
            } catch (LegacyImportException) {
                $this->report->skipped('bingos', "Bingo {$row['id']} has no valid date.");

                continue;
            }

            if (! isset($this->playerIds[$bingo['player_id']])) {
                $this->report->skipped('bingos', "Bingo {$bingo['id']} refers to a player that does not exist.");

                continue;
            }

            if ($bingo['is_valid'] === null) {
                $bingo['is_valid'] = new Bingo(['date' => $bingo['date'], 'word' => $bingo['word']])->determineValidity();
                $this->report->repaired('bingos', "Bingo {$bingo['id']} had no validity; worked out from the word list as " . ($bingo['is_valid'] ? 'valid' : 'invalid') . '.');
            }

            $rows[] = $bingo;
        }

        $this->insert('bingos', $rows);
    }

    private function importNews(LegacySource $source): void
    {
        $this->report->source('news', $source->count('news'));
        $this->insert('news', array_map($this->transform->news(...), $this->all($source, 'news')));
    }

    private function importPages(LegacySource $source): void
    {
        $this->report->source('pages', $source->count('pages'));
        $this->insert('pages', array_map($this->transform->page(...), $this->all($source, 'pages')));
    }

    private function importRatings(LegacySource $source): void
    {
        $this->report->source('ratings', $source->count('ratings'));
        $rows = [];

        foreach ($source->rows('ratings') as $row) {
            $rating = $this->transform->rating($row);

            // The old site recorded a new player's initial rating as a placeholder rating on 1970-01-01.
            // It is not a rated night: it becomes the player's initial_rating instead.
            if ($rating['date'] === self::PLACEHOLDER_RATING_DATE && $rating['games_played'] === null) {
                $this->placeholderRatings[$rating['player_id']] = (int) $rating['ending_rating'];
                $this->report->skipped('ratings', "Rating {$rating['id']} is the placeholder initial rating of player {$rating['player_id']}; it became their initial rating.", expected: true);

                continue;
            }

            if (! isset($this->playerIds[$rating['player_id']])) {
                $this->report->skipped(
                    'ratings',
                    "Rating {$rating['id']} refers to player {$rating['player_id']}, who does not exist.",
                    expected: in_array($rating['player_id'], self::EXPECTED_MISSING_RATING_PLAYERS, true),
                );

                continue;
            }

            $rows[] = $rating;
        }

        $this->insert('ratings', $rows);

        $this->setInitialRatings();

        foreach ($this->placeholderRatings as $playerId => $rating) {
            if (isset($this->playerIds[$playerId])) {
                DB::table('players')->where('id', $playerId)->update(['initial_rating' => $rating]);
            }
        }
    }

    /**
     * New players were not all given the same rating, so each player's initial rating is the rating
     * they started their first rated night with. Players who were never rated keep the club default.
     */
    private function setInitialRatings(): void
    {
        DB::update('
            update players set initial_rating = first_night.starting_rating
            from (
                select distinct on (player_id) player_id, starting_rating
                from ratings
                where date is not null and starting_rating is not null
                order by player_id, date
            ) as first_night
            where first_night.player_id = players.id
        ');
    }

    private function importResources(LegacySource $source): void
    {
        $this->report->source('resource_groups', $source->count('resourcegroups'));
        $this->insert('resource_groups', array_map($this->transform->resourceGroup(...), $this->all($source, 'resourcegroups')));

        $this->report->source('resources', $source->count('resources'));
        $this->insert('resources', array_map($this->transform->resource(...), $this->all($source, 'resources')));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function all(LegacySource $source, string $table): array
    {
        return [...$source->rows($table)];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function insert(string $table, array $rows): void
    {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            DB::table($table)->insert($chunk);
        }

        $this->report->imported($table, count($rows));
    }

    private function resetSequences(): void
    {
        foreach ([...self::OWNED_TABLES, 'users'] as $table) {
            DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM {$table}");
        }
    }

    /**
     * Compares what was read with what is now in the database and checks the pairing of games.
     */
    private function verify(LegacySource $source): void
    {
        $this->verifyEncoding($source);

        foreach ($this->report->tables() as $table => $counts) {
            $actual = DB::table($table)->count();

            if ($table === 'users') {
                continue;
            }

            if ($actual !== $counts['source'] - $counts['skipped']) {
                $this->report->fail("{$table}: {$counts['source']} read, {$counts['skipped']} skipped, but {$actual} are in the database.");
            }
        }

        $unpaired = DB::table('games as g')
            ->leftJoin('games as m', 'm.id', '=', 'g.matching_game_id')
            ->whereNotNull('g.matching_game_id')
            ->where(fn ($query) => $query->whereNull('m.id')->orWhereColumn('m.matching_game_id', '!=', 'g.id'))
            ->count();

        if ($unpaired > 0) {
            $this->report->fail("{$unpaired} games point at a partner that does not point back.");
        }

        $mismatched = DB::table('games as g')
            ->join('games as m', 'm.id', '=', 'g.matching_game_id')
            ->where(fn ($query) => $query
                ->whereColumn('m.player_id', '!=', 'g.opponent_id')
                ->orWhereColumn('m.player_score', '!=', 'g.opponent_score')
                ->orWhereColumn('m.date', '!=', 'g.date'))
            ->count();

        if ($mismatched > 0) {
            $this->report->fail("{$mismatched} games are paired with a game that is not their mirror image.");
        }
    }

    /**
     * Rows containing characters that a wrong character set would mangle must match on both sides.
     */
    private function verifyEncoding(LegacySource $source): void
    {
        $targets = ['news' => ['title', 'body'], 'pages' => ['title', 'body'], 'resources' => ['title', 'description'], 'players' => ['firstname', 'lastname']];
        $sources = ['news' => 'news', 'pages' => 'pages', 'resources' => 'resources', 'players' => 'players'];

        foreach ($targets as $table => $columns) {
            foreach (['®', '–', 'é'] as $character) {
                $expected = 0;

                foreach ($source->rows($sources[$table]) as $row) {
                    foreach ($columns as $column) {
                        if (str_contains((string) ($row[$column] ?? ''), $character)) {
                            $expected++;

                            break;
                        }
                    }
                }

                $query = DB::table($table)->where(function ($query) use ($columns, $character): void {
                    foreach ($columns as $column) {
                        $query->orWhere($column, 'like', "%{$character}%");
                    }
                });

                if ($expected !== $query->count()) {
                    $this->report->fail("{$table}: rows containing '{$character}' differ between the old and new database (character set problem?).");
                }
            }
        }
    }
}
