<?php

namespace Tests\Feature;

use App\Models\Word;
use App\Models\WordList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WordListPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_index_links_to_the_common_stems(): void
    {
        $this->get(route('word-lists.index'))
            ->assertOk()
            ->assertSee(route('word-lists.stem', 'tisane'), false)
            ->assertSee('SENIOR');
    }

    public function test_a_stem_page_lists_the_words_for_each_extra_letter_from_the_list_in_effect(): void
    {
        $old = WordList::factory()->effective('2019-03-01')->create(['id' => 'old']);
        $current = WordList::factory()->effective('2021-01-06')->create(['id' => 'current']);
        Word::factory()->for($current)->spelling('stoned')->create();
        Word::factory()->for($current)->spelling('tonsed')->create();
        Word::factory()->for($old)->spelling('onlyold')->create();

        $this->get(route('word-lists.stem', 'tones'))
            ->assertOk()
            ->assertSee('CURRENT')
            ->assertSee('DENOST')
            ->assertSee('STONED')
            ->assertSee('TONSED');

        $this->get(route('word-lists.stem', ['stem' => 'tones', 'list' => 'old']))->assertOk()->assertSee('OLD');
    }

    public function test_an_unknown_list_or_a_malformed_stem_is_rejected(): void
    {
        WordList::factory()->effective('2021-01-06')->create();

        $this->get(route('word-lists.stem', ['stem' => 'tones', 'list' => 'nope']))->assertSessionHasErrors('list');
        $this->get('/wordlists/stem/ab')->assertNotFound();
        $this->get('/wordlists/stem/abcdefgh')->assertNotFound();
    }
}
