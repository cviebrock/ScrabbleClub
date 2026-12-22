<?php

namespace Tests\Feature\Admin;

use App\Models\Bingo;
use App\Models\User;
use App\Models\Word;
use App\Models\WordList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WordListAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  list<string>  $words
     */
    private function existingList(string $id, string $effective, array $words): WordList
    {
        $list = WordList::factory()->effective($effective)->create(['id' => $id]);

        foreach ($words as $word) {
            Word::factory()->for($list, 'wordList')->spelling($word)->create();
        }

        return $list;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function upload(string $contents, array $overrides = []): TestResponse
    {
        return $this->post(route('admin.word-lists.store'), [
            'list' => 'wow28',
            'effective_date' => '2028-01-01',
            'file' => UploadedFile::fake()->createWithContent('words.txt', $contents),
            ...$overrides,
        ]);
    }

    private function token(TestResponse $response): string
    {
        return basename((string) $response->headers->get('Location'));
    }

    public function test_the_page_lists_the_word_lists_with_the_one_in_effect(): void
    {
        $this->existingList('nwl2020', '2021-01-06', ['aa', 'qi']);
        $this->existingList('wow24', '2024-01-01', ['aa', 'qi', 'za']);
        $this->existingList('wow99', '2099-01-01', ['aa']);

        $this->get(route('admin.word-lists.index'))
            ->assertOk()
            ->assertSeeInOrder(['WOW99', 'WOW24', 'in effect now', 'NWL2020'])
            ->assertSee('(upcoming)');
    }

    public function test_a_file_is_checked_and_summarised_before_anything_changes(): void
    {
        $this->existingList('wow24', '2024-01-01', ['aa', 'qi', 'stoned', 'oldword']);

        $response = $this->upload("AA\r\nqi\r\nstoned\nnewword\n\nnewword\nanother\n");
        $response->assertRedirect();

        $this->assertNull(WordList::find('wow28'));
        $this->assertSame(0, Word::query()->where('word_list_id', 'wow28')->count());

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('WOW28')
            ->assertSee('01-Jan-2028')
            ->assertSeeInOrder(['Total words', '5', 'New words added', '2', 'Old words removed', '1'])
            ->assertSee('compared with WOW24')
            ->assertSee('1 repeated line');
    }

    public function test_confirming_loads_the_words_and_sets_the_date(): void
    {
        $this->existingList('wow24', '2024-01-01', ['aa', 'qi', 'oldword']);

        $token = $this->token($this->upload("aa\nqi\nnewword\n"));

        $this->post(route('admin.word-lists.confirm', $token))
            ->assertRedirect(route('admin.word-lists.index'))
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'WOW28 loaded: 3 words (1 added, 1 removed)'));

        $list = WordList::findOrFail('wow28');
        $this->assertSame('2028-01-01', $list->effective_date->toDateString());
        $this->assertEqualsCanonicalizing(['aa', 'qi', 'newword'], $list->words()->pluck('word')->all());
        $this->assertSame('denorww', Word::where('word_list_id', 'wow28')->where('word', 'newword')->value('alphagram'));
        $this->assertSame(3, WordList::findOrFail('wow24')->words()->count());

        $this->assertSame([], Storage::allFiles());
        $this->post(route('admin.word-lists.confirm', $token))->assertRedirect(route('admin.word-lists.index'))->assertSessionHas('error');
    }

    public function test_a_new_list_is_compared_with_the_list_in_effect_before_its_date(): void
    {
        $this->existingList('nwl2020', '2021-01-06', ['aa', 'old1']);
        $this->existingList('wow24', '2024-01-01', ['aa', 'qi']);
        $this->existingList('wow30', '2030-01-01', ['aa']);

        $this->get($this->upload("aa\nqi\nza\n")->headers->get('Location'))
            ->assertSee('compared with WOW24')
            ->assertSeeInOrder(['New words added', '1', 'Old words removed', '0']);
    }

    public function test_uploading_to_an_existing_name_replaces_that_list(): void
    {
        $this->existingList('wow24', '2024-01-01', ['aa', 'qi', 'oldword']);

        $response = $this->upload("aa\nqi\nza\n", ['list' => 'WOW24', 'effective_date' => '2024-02-01']);

        $this->get($response->headers->get('Location'))
            ->assertSee('will be replaced with these words')
            ->assertSee('the list being replaced')
            ->assertSeeInOrder(['New words added', '1', 'Old words removed', '1']);

        $this->post(route('admin.word-lists.confirm', $this->token($response)));

        $list = WordList::findOrFail('wow24');
        $this->assertSame('2024-02-01', $list->effective_date->toDateString());
        $this->assertEqualsCanonicalizing(['aa', 'qi', 'za'], $list->words()->pluck('word')->all());
    }

    public function test_the_first_list_has_nothing_to_compare_with(): void
    {
        $this->get($this->upload("aa\nqi\n")->headers->get('Location'))
            ->assertSee('every word is new')
            ->assertDontSee('Old words removed');
    }

    public function test_it_warns_about_bingos_already_entered_after_the_effective_date(): void
    {
        Bingo::factory()->count(2)->create(['date' => '2028-03-01']);
        Bingo::factory()->create(['date' => '2027-03-01']);

        $this->get($this->upload("aa\n")->headers->get('Location'))->assertSee('2 bingos already entered on or after 01-Jan-2028');
    }

    public function test_lines_that_are_not_words_are_rejected_with_their_line_numbers(): void
    {
        $this->upload("aa\nqi\nnot a word\nab-c\nover17lettersssssss\n\nza\n")
            ->assertSessionHasErrors('file');

        $message = session('errors')->first('file');
        $this->assertStringContainsString('3 lines could not be read', $message);
        $this->assertStringContainsString('line 3: “not a word”', $message);
        $this->assertStringContainsString('line 4: “ab-c”', $message);
        $this->assertSame([], Storage::allFiles());
    }

    public function test_an_empty_file_is_rejected(): void
    {
        $this->upload("\n\n")->assertSessionHasErrors(['file' => 'The file does not contain any words.']);
    }

    public function test_the_form_is_validated(): void
    {
        $this->upload("aa\n", ['list' => 'WOW 28!', 'effective_date' => '1 Jan 2028'])->assertSessionHasErrors(['list', 'effective_date']);
        $this->upload("aa\n", ['list' => '28wow'])->assertSessionHasErrors('list');
        $this->post(route('admin.word-lists.store'), ['list' => 'wow28', 'effective_date' => '2028-01-01'])->assertSessionHasErrors('file');
        $this->upload('aa', ['file' => UploadedFile::fake()->createWithContent('words.csv', 'aa')])->assertSessionHasErrors('file');
    }

    public function test_cancelling_discards_the_upload(): void
    {
        $token = $this->token($this->upload("aa\n"));
        $this->assertNotEmpty(Storage::allFiles());

        $this->delete(route('admin.word-lists.cancel', $token))->assertRedirect(route('admin.word-lists.index'));

        $this->assertSame([], Storage::allFiles());
        $this->assertNull(WordList::find('wow28'));
        $this->get(route('admin.word-lists.review', $token))->assertRedirect(route('admin.word-lists.index'));
    }

    public function test_an_expired_upload_asks_for_the_file_again(): void
    {
        $token = $this->token($this->upload("aa\n"));
        Cache::forget("word-list-upload.{$token}");

        $this->get(route('admin.word-lists.review', $token))->assertRedirect(route('admin.word-lists.index'))->assertSessionHas('error');
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        auth()->logout();

        $this->get(route('admin.word-lists.index'))->assertRedirect(route('login'));
        $this->post(route('admin.word-lists.store'))->assertRedirect(route('login'));
    }
}
