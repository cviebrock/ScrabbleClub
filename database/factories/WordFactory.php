<?php

namespace Database\Factories;

use App\Models\Word;
use App\Models\WordList;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Word>
 */
class WordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $word = fake()->unique()->lexify(str_repeat('?', fake()->numberBetween(2, 8)));

        return [
            'word_list_id' => WordList::factory(),
            'word'         => $word,
            'alphagram'    => Word::alphagram($word),
        ];
    }

    /**
     * A specific word, with its alphagram computed.
     */
    public function spelling(string $word): static
    {
        return $this->state(fn (): array => [
            'word'      => strtolower($word),
            'alphagram' => Word::alphagram($word),
        ]);
    }
}
