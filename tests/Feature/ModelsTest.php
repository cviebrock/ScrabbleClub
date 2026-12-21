<?php

namespace Tests\Feature;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\News;
use App\Models\Player;
use App\Models\Rating;
use App\Models\Resource;
use App\Models\Word;
use App\Models\WordList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_game_spread_is_calculated_when_saved(): void
    {
        $game = Game::factory()->create(['player_score' => 400, 'opponent_score' => 425]);
        $this->assertSame(-25, $game->spread);

        $game->update(['player_score' => 450]);
        $this->assertSame(25, $game->fresh()->spread);
    }

    public function test_matched_games_point_at_each_other(): void
    {
        $game = Game::factory()->matched()->create(['player_score' => 400, 'opponent_score' => 350]);
        $mirror = $game->fresh()->matchingGame;

        $this->assertSame($game->id, $mirror->matching_game_id);
        $this->assertSame($game->opponent_id, $mirror->player_id);
        $this->assertSame(-50, $mirror->spread);
        $this->assertCount(2, Game::complete()->get());
    }

    public function test_games_can_be_limited_to_a_year(): void
    {
        Game::factory()->create(['date' => '2023-05-04']);
        Game::factory()->create(['date' => '2024-05-02']);

        $this->assertCount(1, Game::inYear(2024)->get());
    }

    public function test_player_ratings_default_to_the_initial_rating(): void
    {
        $player = Player::factory()->create();
        $this->assertSame(1000, $player->currentRating());

        Rating::factory()->for($player)->create(['date' => '2024-01-04', 'ending_rating' => 1100]);
        Rating::factory()->for($player)->create(['date' => '2024-01-11', 'ending_rating' => 1150]);

        $this->assertSame(1150, $player->currentRating());
        $this->assertSame(1100, $player->ratingBefore(now()->setDate(2024, 1, 11)));
        $this->assertSame(1000, $player->ratingBefore(now()->setDate(2024, 1, 4)));
    }

    public function test_player_full_name(): void
    {
        $player = Player::factory()->make(['firstname' => 'Ada', 'lastname' => 'Lovelace']);

        $this->assertSame('Ada Lovelace', $player->full_name);
    }

    public function test_bingo_words_are_stored_lower_case_and_shown_upper_case(): void
    {
        $bingo = Bingo::factory()->create(['word' => ' Stoned ', 'score' => 72]);

        $this->assertSame('stoned', $bingo->getRawOriginal('word'));
        $this->assertSame('STONED', $bingo->word);
        $this->assertSame('STONED (72)', $bingo->wordAndScore());
    }

    public function test_bingo_validity_uses_the_word_list_in_effect_on_its_date(): void
    {
        $old = WordList::factory()->effective('2019-03-01')->create();
        $new = WordList::factory()->effective('2021-01-06')->create();
        Word::factory()->for($old)->spelling('slurword')->create();
        Word::factory()->for($new)->spelling('okay')->create();

        $this->assertTrue(Bingo::factory()->make(['word' => 'slurword', 'date' => '2020-01-01'])->determineValidity());
        $this->assertFalse(Bingo::factory()->make(['word' => 'slurword', 'date' => '2021-01-06'])->determineValidity());
        $this->assertTrue(Bingo::factory()->make(['word' => 'okay', 'date' => '2022-01-01'])->determineValidity());
    }

    public function test_word_list_in_effect_for_a_date(): void
    {
        WordList::factory()->effective('2019-03-01')->create(['id' => 'a']);
        WordList::factory()->effective('2021-01-06')->create(['id' => 'b']);
        WordList::factory()->undated()->create(['id' => 'c']);

        $this->assertSame('a', WordList::effectiveOn(now()->setDate(2019, 3, 1))->id);
        $this->assertSame('a', WordList::effectiveOn(now()->setDate(2021, 1, 5))->id);
        $this->assertSame('b', WordList::effectiveOn(now()->setDate(2021, 1, 6))->id);
        $this->assertSame('a', WordList::effectiveOn(now()->setDate(2010, 1, 1))->id);
        $this->assertSame('b', WordList::current()->id);
    }

    public function test_word_list_in_effect_requires_a_dated_list(): void
    {
        WordList::factory()->undated()->create();

        $this->expectException(RuntimeException::class);

        WordList::effectiveOn(now());
    }

    public function test_alphagrams_and_stems(): void
    {
        $list = WordList::factory()->create();
        Word::factory()->for($list)->spelling('stoned')->create();
        Word::factory()->for($list)->spelling('tones')->create();

        $this->assertSame('denost', Word::alphagram('STONED'));
        $this->assertSame(['stoned'], Word::inList($list)->stem('tones')->pluck('word')->all());
    }

    public function test_news_renders_markdown_and_summarises_two_paragraphs(): void
    {
        $news = News::factory()->create(['title' => 'Big News, Folks!', 'body' => "One **bold**.\n\nTwo.\n\nThree."]);

        $this->assertSame('big-news-folks', $news->slug);
        $this->assertStringContainsString('<strong>bold</strong>', (string) $news->summary_html);
        $this->assertStringContainsString('Two.', (string) $news->summary_html);
        $this->assertStringNotContainsString('Three.', (string) $news->summary_html);
        $this->assertStringContainsString('Three.', (string) $news->body_html);
        $this->assertCount(1, News::active()->get());
        News::factory()->inactive()->create();
        $this->assertCount(1, News::active()->get());
    }

    public function test_file_resources_expose_their_stored_path_and_name_and_delete_the_file(): void
    {
        Storage::fake('local');
        $resource = Resource::factory()->file('Club Rules.pdf')->create(['url' => 'file://abc123/Club Rules.pdf']);
        Storage::disk('local')->put('resources/abc123', 'contents');

        $this->assertTrue($resource->isFile());
        $this->assertSame('resources/abc123', $resource->filePath());
        $this->assertSame('Club Rules.pdf', $resource->fileName());

        $resource->delete();

        Storage::disk('local')->assertMissing('resources/abc123');
    }

    public function test_link_resources_are_not_files(): void
    {
        $this->assertFalse(Resource::factory()->link()->make()->isFile());
    }
}
