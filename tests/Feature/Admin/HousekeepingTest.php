<?php

namespace Tests\Feature\Admin;

use App\Models\Bingo;
use App\Models\Page;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HousekeepingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_the_page_links_to_the_editors_the_word_lists_and_each_year_of_bingos(): void
    {
        foreach (['home', 'about', 'privacy'] as $uri) {
            Page::factory()->create(['uri' => $uri]);
        }
        Bingo::factory()->create(['date' => '2024-05-02']);
        Bingo::factory()->create(['date' => '2025-01-09']);

        $this->get(route('admin.housekeeping'))
            ->assertOk()
            ->assertSee(route('admin.pages.edit', 'home'), false)
            ->assertSee(route('admin.pages.edit', 'about'), false)
            ->assertSee(route('admin.pages.edit', 'privacy'), false)
            ->assertSee(route('admin.word-lists.index'), false)
            ->assertSee(route('admin.housekeeping.bingos'), false)
            ->assertSee(route('admin.housekeeping.bingos', 2024), false)
            ->assertSee(route('admin.housekeeping.bingos', 2025), false);
    }

    /**
     * @return list<list<string|null>>
     */
    private function csv(string $content): array
    {
        return array_map(fn (string $line): array => str_getcsv($line, escape: ''), array_values(array_filter(explode("\n", $content))));
    }

    public function test_all_bingos_are_exported_oldest_first_with_phonies_marked(): void
    {
        $ann = Player::factory()->create(['firstname' => 'Ann', 'lastname' => 'Anderson']);
        Bingo::factory()->for($ann)->create(['date' => '2025-01-09', 'word' => 'planets', 'score' => 80]);
        Bingo::factory()->for($ann)->phoney()->create(['date' => '2024-05-02', 'word' => 'zzzzzzz', 'score' => null]);

        $response = $this->get(route('admin.housekeeping.bingos'))->assertOk();

        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('bingos-20250109.csv', $response->headers->get('Content-Disposition'));

        $this->assertSame([
            ['date', 'player', 'bingo', 'phoney', 'score'],
            ['2024-05-02', 'Ann Anderson', 'ZZZZZZZ', 'x', ''],
            ['2025-01-09', 'Ann Anderson', 'PLANETS', '', '80'],
        ], $this->csv($response->streamedContent()));
    }

    public function test_the_exported_player_name_is_the_players_full_name(): void
    {
        $cher = Player::factory()->create(['firstname' => '', 'lastname' => 'Cher']);
        Bingo::factory()->for($cher)->create(['date' => '2025-01-09', 'word' => 'planets', 'score' => 80]);

        $rows = $this->csv($this->get(route('admin.housekeeping.bingos'))->streamedContent());

        $this->assertSame('Cher', $rows[1][1]);
    }

    public function test_the_export_can_be_limited_to_one_year(): void
    {
        Bingo::factory()->create(['date' => '2024-05-02', 'word' => 'oldword']);
        Bingo::factory()->create(['date' => '2025-01-09', 'word' => 'newword']);

        $response = $this->get(route('admin.housekeeping.bingos', 2024))->assertOk();

        $this->assertStringContainsString('bingos-2024.20240502.csv', $response->headers->get('Content-Disposition'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('OLDWORD', $content);
        $this->assertStringNotContainsString('NEWWORD', $content);
    }

    public function test_the_export_year_must_be_within_the_years_the_club_has_used_the_site(): void
    {
        $this->get(route('admin.housekeeping.bingos', config('scrabble.first_year') - 1))->assertNotFound();
        $this->get(route('admin.housekeeping.bingos', config('scrabble.current_year') + 1))->assertNotFound();
        $this->get(route('admin.housekeeping.bingos', config('scrabble.first_year')))->assertOk();
    }

    public function test_an_export_with_no_bingos_is_just_the_header(): void
    {
        $this->assertSame([['date', 'player', 'bingo', 'phoney', 'score']], $this->csv($this->get(route('admin.housekeeping.bingos', 2020))->streamedContent()));
    }

    public function test_the_export_is_for_administrators_only(): void
    {
        auth()->logout();

        $this->get(route('admin.housekeeping'))->assertRedirect(route('login'));
        $this->get(route('admin.housekeeping.bingos'))->assertRedirect(route('login'));
    }
}
