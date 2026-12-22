<?php

namespace Tests\Feature\Admin;

use App\Models\Bingo;
use App\Models\Player;
use App\Models\User;
use App\Models\Word;
use App\Models\WordList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BingoAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_search_needs_three_letters_and_shows_at_most_25_matches(): void
    {
        Bingo::factory()->count(30)->create(['word' => 'stoners']);
        Bingo::factory()->create(['word' => 'unrelated']);

        $search = Livewire::test('bingo-search')
            ->set('search', 'st')
            ->assertDontSee('STONERS')
            ->set('search', 'ONER')
            ->assertSee('STONERS')
            ->assertDontSee('UNRELATED');

        $this->assertCount(25, $search->instance()->results);
    }

    public function test_search_treats_wildcards_literally_and_reports_no_matches(): void
    {
        Bingo::factory()->create(['word' => 'stoners']);

        Livewire::test('bingo-search')->set('search', '%%%')->assertSee('No bingos match');
    }

    public function test_editing_a_bingo_rechecks_it_against_the_word_list_for_its_date(): void
    {
        $list = WordList::factory()->effective('2020-01-01')->create();
        Word::factory()->for($list, 'wordList')->spelling('stoned')->create();
        $bingo = Bingo::factory()->phoney()->create(['date' => '2024-05-02', 'word' => 'stonde']);
        $player = Player::factory()->create();

        $this->put(route('admin.bingos.update', $bingo), [
            'date' => '2024-05-02', 'player_id' => $player->id, 'word' => 'STONED', 'score' => '72',
        ])->assertRedirect(route('admin.bingos.edit', $bingo))
            ->assertSessionHas('success', sprintf('Bingo “STONED” updated. It is a valid bingo according to the %s wordlist.', mb_strtoupper($list->id)));

        $bingo->refresh();
        $this->assertSame('STONED', $bingo->word);
        $this->assertSame(72, $bingo->score);
        $this->assertSame($player->id, $bingo->player_id);
        $this->assertTrue($bingo->is_valid);

        $this->put(route('admin.bingos.update', $bingo), [
            'date' => '2024-05-02', 'player_id' => $player->id, 'word' => 'stonde', 'score' => '',
        ])->assertSessionHas('success', fn (string $message) => str_contains($message, 'not a valid bingo according to the ' . mb_strtoupper($list->id) . ' wordlist'));

        $this->assertFalse($bingo->fresh()->is_valid);
        $this->assertNull($bingo->fresh()->score);
    }

    public function test_a_bingo_before_the_earliest_word_list_is_checked_against_that_list(): void
    {
        $list = WordList::factory()->effective('2019-03-01')->create(['id' => 'nwl2018']);
        Word::factory()->for($list, 'wordList')->spelling('stoned')->create();
        $bingo = Bingo::factory()->create(['date' => '2015-01-01']);

        $this->put(route('admin.bingos.update', $bingo), [
            'date' => '2015-01-01', 'player_id' => $bingo->player_id, 'word' => 'stoned', 'score' => '70',
        ])->assertSessionHas('success', fn (string $message) => str_contains($message, 'according to the NWL2018 wordlist'));

        $this->assertTrue($bingo->fresh()->is_valid);
    }

    public function test_search_results_are_newest_first(): void
    {
        Bingo::factory()->create(['word' => 'stoners', 'date' => '2020-01-01']);
        Bingo::factory()->create(['word' => 'stoners', 'date' => '2024-01-01']);
        Bingo::factory()->create(['word' => 'stoners', 'date' => '2022-01-01']);

        $search = Livewire::test('bingo-search')->set('search', 'stoners');

        $this->assertSame(
            ['2024-01-01', '2022-01-01', '2020-01-01'],
            $search->instance()->results->map(fn (Bingo $bingo) => $bingo->date->toDateString())->all(),
        );
    }

    public function test_without_a_word_list_validity_is_left_alone(): void
    {
        $bingo = Bingo::factory()->create(['is_valid' => true]);

        $this->put(route('admin.bingos.update', $bingo), [
            'date' => $bingo->date->toDateString(), 'player_id' => $bingo->player_id, 'word' => 'anything', 'score' => '60',
        ])->assertSessionHas('success');

        $this->assertTrue($bingo->fresh()->is_valid);
        $this->assertSame('ANYTHING', $bingo->fresh()->word);
    }

    public function test_the_edit_rules(): void
    {
        $bingo = Bingo::factory()->for(Player::factory()->create(['firstname' => 'Ann', 'lastname' => 'Anderson']))->create();

        $this->put(route('admin.bingos.update', $bingo), ['date' => 'nope', 'player_id' => 99999, 'word' => 'a b1', 'score' => '5000'])
            ->assertSessionHasErrors(['date', 'player_id', 'word', 'score']);

        $this->get(route('admin.bingos.edit', $bingo))->assertOk()->assertSee('Ann Anderson');
    }

    public function test_a_bingo_cannot_score_less_than_55(): void
    {
        $bingo = Bingo::factory()->create();

        $this->put(route('admin.bingos.update', $bingo), ['date' => '2024-05-02', 'player_id' => $bingo->player_id, 'word' => 'stoned', 'score' => '52'])
            ->assertSessionHasErrors('score');
    }

    public function test_a_bingo_can_be_deleted(): void
    {
        $bingo = Bingo::factory()->create();

        $this->delete(route('admin.bingos.destroy', $bingo))->assertRedirect(route('admin.bingos.index'));

        $this->assertModelMissing($bingo);
    }
}
