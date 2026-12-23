<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use App\Models\Word;
use App\Models\WordList;
use App\Support\LegacyImport\ArrayLegacySource;
use App\Support\LegacyImport\ImportReport;
use App\Support\LegacyImport\LegacyImporter;
use App\Support\LegacyImport\LegacyImportException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportLegacyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, list<array<string, mixed>>>  $overrides
     */
    private function source(array $overrides = []): ArrayLegacySource
    {
        $stamps = ['created_at' => '2024-01-01 10:00:00', 'updated_at' => '2024-01-01 10:00:00'];
        $game = fn (int $id, int $player, int $opponent, int $score, int $against, int $partner): array => [
            'id'            => $id, 'date' => '2024-04-25', 'player_id' => $player, 'opponent_id' => $opponent,
            'player_score'  => $score, 'opponent_score' => $against, 'spread' => $score - $against,
            'matching_game' => $partner, ...$stamps,
        ];

        return new ArrayLegacySource([
            'players' => [
                ['id' => 1, 'firstname' => 'Ann ', 'lastname' => 'Admin', 'email' => 'ann@example.com', 'password' => 'x', 'naspa_id' => null, 'naspa_rating' => null, ...$stamps],
                ['id' => 2, 'firstname' => 'Bob', 'lastname' => 'Player', 'email' => '', 'password' => '', 'naspa_id' => null, 'naspa_rating' => null, ...$stamps],
                ['id' => 3, 'firstname' => 'Cy', 'lastname' => 'Duplicate', 'email' => 'ANN@example.com', 'password' => '', 'naspa_id' => null, 'naspa_rating' => null, ...$stamps],
            ],
            'games' => [
                $game(1, 1, 2, 400, 350, 2),
                $game(2, 2, 1, 350, 400, 1),
                $game(3, 1, 2, 300, 310, 99), // dangling partner...
                $game(4, 2, 1, 310, 300, 0),  // ...whose mirror is found by shape
                $game(5, 1, 9, 100, 100, 0),  // missing opponent
                $game(6, 1, 2, 200, 100, 0),  // genuinely unmatched
            ],
            'bingos' => [
                ['id' => 1, 'date' => '2024-04-25', 'player_id' => 1, 'word' => 'Stoned', 'score' => 72, 'valid' => 1, ...$stamps],
                ['id' => 2, 'date' => '2024-04-25', 'player_id' => 2, 'word' => 'zzzzzzz', 'score' => null, 'valid' => null, ...$stamps],
                ['id' => 3, 'date' => '2024-04-25', 'player_id' => 8, 'word' => 'ghost', 'score' => null, 'valid' => 1, ...$stamps],
            ],
            'news' => [
                ['id' => 1, 'date' => '2013-01-01 00:00:00', 'title' => 'Hello®', 'body' => 'Body – text', 'author_id' => 1, 'active' => 1, 'fb_album' => '', ...$stamps],
            ],
            'pages' => [
                ['id' => 1, 'url' => 'home', 'title' => 'Home®', 'body' => 'Hi', ...$stamps],
            ],
            'ratings' => [
                ['id' => 1, 'player_id' => 1, 'date' => '2024-04-25', 'starting_rating' => 1200, 'games_played' => 4, 'games_won' => '2.00', 'total_opp_ratings' => 4800, 'kfactor' => 30, 'expected_wins' => '2.00', 'performance_rating' => 1200, 'ending_rating' => 1200, ...$stamps],
                ['id' => 3, 'player_id' => 2, 'date' => '1970-01-01', 'starting_rating' => null, 'games_played' => null, 'games_won' => null, 'total_opp_ratings' => null, 'kfactor' => null, 'expected_wins' => null, 'performance_rating' => null, 'ending_rating' => 1400, ...$stamps],
                ['id' => 2, 'player_id' => 146, 'date' => '2024-04-25', 'starting_rating' => 1200, 'games_played' => 4, 'games_won' => '2.00', 'total_opp_ratings' => 4800, 'kfactor' => 30, 'expected_wins' => '2.00', 'performance_rating' => 1200, 'ending_rating' => 1200, ...$stamps],
            ],
            'resourcegroups' => [
                ['id' => 1, 'title' => 'Links', 'sort_order' => 1, 'private' => 0, ...$stamps],
            ],
            'resources' => [
                ['id' => 1, 'resourcegroup_id' => 1, 'title' => 'NASPA', 'description' => '', 'url' => 'https://example.com', 'active' => 1, 'sort_order' => 1, ...$stamps],
            ],
            ...$overrides,
        ]);
    }

    private function wordList(): void
    {
        $list = WordList::factory()->effective('2024-01-01')->create(['id' => 'wow24']);
        Word::factory()->for($list)->spelling('stoned')->create();
    }

    public function test_it_imports_and_repairs_the_old_data(): void
    {
        $this->wordList();

        $report = app(LegacyImporter::class)->import($this->source(), [1]);

        $this->assertTrue($report->passed(), implode("\n", $report->failures()));
        $this->assertSame(3, DB::table('players')->count());
        $this->assertNull(DB::table('players')->where('id', 2)->value('email'));
        $this->assertNull(DB::table('players')->where('id', 3)->value('email'));
        $this->assertSame('Ann', DB::table('players')->where('id', 1)->value('firstname'));

        // A player starts on the rating of their first rated night; the others on the club default.
        $this->assertSame(1200, DB::table('players')->where('id', 1)->value('initial_rating'));
        $this->assertSame(1400, DB::table('players')->where('id', 2)->value('initial_rating'));

        // The old site's placeholder rating on 1970-01-01 is not imported as a rating.
        $this->assertSame(0, DB::table('ratings')->whereDate('date', '1970-01-01')->count());

        $this->assertSame(5, Game::count());
        $this->assertSame(2, Game::find(1)->matching_game_id);
        $this->assertSame(4, Game::find(3)->matching_game_id);
        $this->assertSame(3, Game::find(4)->matching_game_id);
        $this->assertNull(Game::find(6)->matching_game_id);
        $this->assertSame(1, $report->tables()['games']['skipped']);

        $this->assertTrue((bool) DB::table('bingos')->where('id', 1)->value('is_valid'));
        $this->assertFalse((bool) DB::table('bingos')->where('id', 2)->value('is_valid'));
        $this->assertSame(2, DB::table('bingos')->count());

        $this->assertSame(1, DB::table('ratings')->count());
        $this->assertSame(2, $this->expectedSkips($report));
        $this->assertSame('home', DB::table('pages')->value('uri'));
        $this->assertSame('Hello®', DB::table('news')->value('title'));

        $this->assertSame(['Ann Admin'], User::pluck('name')->all());
        $this->assertSame(1, User::first()->id);
    }

    private function expectedSkips(ImportReport $report): int
    {
        return count(array_filter($report->notes(), fn (array $note): bool => $note['expected']));
    }

    public function test_a_dry_run_changes_nothing(): void
    {
        $this->wordList();

        $report = app(LegacyImporter::class)->import($this->source(), [1], dryRun: true);

        $this->assertTrue($report->passed());
        $this->assertSame(0, DB::table('players')->count());
        $this->assertSame(0, User::count());
    }

    public function test_running_twice_gives_the_same_data_and_keeps_an_admins_password(): void
    {
        $this->wordList();
        $importer = app(LegacyImporter::class);

        $importer->import($this->source(), [1]);
        User::find(1)->update(['password' => 'new-secret']);
        $importer->import($this->source(), [1]);

        $this->assertSame(5, Game::count());
        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('new-secret', User::find(1)->password));
    }

    public function test_an_administrator_without_an_email_is_refused(): void
    {
        $this->wordList();

        $this->expectException(LegacyImportException::class);
        $this->expectExceptionMessage('has no email address');

        app(LegacyImporter::class)->import($this->source(), [2]);
    }

    public function test_a_failure_rolls_everything_back(): void
    {
        $this->wordList();
        DB::table('players')->insert(['id' => 50, 'firstname' => 'Existing', 'lastname' => 'Player', 'initial_rating' => 1000, 'created_at' => now(), 'updated_at' => now()]);

        try {
            app(LegacyImporter::class)->import($this->source(), [2]);
        } catch (LegacyImportException) {
        }

        $this->assertSame(1, DB::table('players')->count());
        $this->assertSame(50, (int) DB::table('players')->value('id'));
    }
}
