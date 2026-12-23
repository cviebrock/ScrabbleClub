<?php

namespace Tests\Feature;

use App\Models\Word;
use App\Models\WordList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportWordsTest extends TestCase
{
    use RefreshDatabase;

    private function wordFile(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'words');
        file_put_contents($path, $contents);

        return $path;
    }

    public function test_it_loads_words_in_any_case_with_any_line_endings(): void
    {
        $file = $this->wordFile("AA\r\nQi\r\n\r\nstoned\nnot a word\nwaytoolongforalistword\n");

        $this->artisanCommand('app:import-words', ['list' => 'wow24', 'file' => $file, '--effective' => '2024-01-01'])
            ->assertSuccessful();

        $list = WordList::find('wow24');
        $this->assertSame('2024-01-01', $list->effective_date->toDateString());
        $this->assertEqualsCanonicalizing(['aa', 'qi', 'stoned'], $list->words()->pluck('word')->all());
        $this->assertSame('denost', Word::where('word', 'stoned')->value('alphagram'));
    }

    public function test_loading_again_does_not_duplicate_and_replace_removes_missing_words(): void
    {
        $this->artisanCommand('app:import-words', ['list' => 'nwl2018', 'file' => $this->wordFile("aa\nqi\n")])->assertSuccessful();
        $this->travel(2)->seconds();
        $this->artisanCommand('app:import-words', ['list' => 'nwl2018', 'file' => $this->wordFile("aa\nza\n"), '--replace' => true])->assertSuccessful();

        $this->assertEqualsCanonicalizing(['aa', 'za'], DB::table('words')->pluck('word')->all());
    }

    public function test_it_can_just_set_a_date_and_rejects_a_bad_one(): void
    {
        $this->artisanCommand('app:import-words', ['list' => 'nwl2020', '--effective' => '2021-01-06'])->assertSuccessful();
        $this->assertSame('2021-01-06', WordList::find('nwl2020')->effective_date->toDateString());

        $this->artisanCommand('app:import-words', ['list' => 'nwl2020', '--effective' => '2021-13-45'])->assertFailed();
        $this->artisanCommand('app:import-words', ['list' => 'nwl2020'])->assertFailed();
    }
}
