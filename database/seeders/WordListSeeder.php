<?php

namespace Database\Seeders;

use App\Models\Word;
use App\Models\WordList;
use Illuminate\Database\Seeder;

/**
 * Creates the three word lists with their effective dates and a handful of sample words.
 * The real dictionaries are loaded with `app:import-words`.
 */
class WordListSeeder extends Seeder
{
    public function run(): void
    {
        $lists = [
            'nwl2018' => '2019-03-01',
            'nwl2020' => '2021-01-06',
            'wow24'   => '2024-01-01',
        ];

        foreach ($lists as $id => $effectiveDate) {
            $list = WordList::updateOrCreate(['id' => $id], ['effective_date' => $effectiveDate]);

            foreach (['aa', 'qi', 'za', 'zax', 'stoned', 'tones'] as $word) {
                Word::firstOrCreate(
                    ['word_list_id' => $list->id, 'word' => $word],
                    ['alphagram' => Word::alphagram($word)],
                );
            }
        }
    }
}
