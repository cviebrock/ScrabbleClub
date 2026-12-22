<?php

namespace App\Http\Requests\Admin;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\Player;
use App\Models\WordList;
use App\Support\ParseBingoList;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * One player's report for one night: their games and their bingos.
 */
class GamesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The form has room for more games than are usually played, so rows left blank are dropped
     * (keeping their positions, so errors still point at the right row).
     */
    protected function prepareForValidation(): void
    {
        $rows = $this->input('games', []);

        $games = array_filter(
            is_array($rows) ? $rows : [],
            fn (mixed $row): bool => is_array($row) && array_filter($row, fn (mixed $value): bool => $value !== null && $value !== '') !== [],
        );

        $this->merge(['games' => $games]);
    }

    /**
     * @return array<string, array<mixed>|string|ValidationRule>
     */
    public function rules(): array
    {
        return [
            'date'                   => ['required', 'date_format:Y-m-d'],
            'player_id'              => ['required', 'integer', 'exists:players,id'],
            'games'                  => ['required', 'array'],
            'games.*.opponent_id'    => ['required', 'integer', 'exists:players,id', 'different:player_id'],
            'games.*.player_score'   => ['required', 'integer', 'min:0', 'max:' . Game::MAXIMUM_SCORE],
            'games.*.opponent_score' => ['required', 'integer', 'min:0', 'max:' . Game::MAXIMUM_SCORE],
            'bingos'                 => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'games.required'                  => 'Enter at least one game.',
            'games.*.opponent_id.required'    => 'Choose the opponent.',
            'games.*.opponent_id.exists'      => 'Choose the opponent from the list.',
            'games.*.opponent_id.different'   => 'A player cannot play themselves.',
            'games.*.player_score.required'   => 'Enter the score.',
            'games.*.opponent_score.required' => 'Enter the score.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['player_id' => 'player'];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $entries = ParseBingoList::parse($this->input('bingos'));

            foreach ($entries as $entry) {
                if ($entry['word'] === null || strlen($entry['word']) < 2 || strlen($entry['word']) > 15) {
                    $validator->errors()->add('bingos', "“{$entry['text']}” is not a bingo. Enter a word and optionally its score after a space, for example “stoned 72”.");
                } elseif ($entry['score'] !== null && ($entry['score'] < Bingo::MINIMUM_SCORE || $entry['score'] > Bingo::MAXIMUM_SCORE)) {
                    $validator->errors()->add('bingos', "“{$entry['text']}” has an impossible score: a bingo scores at least " . Bingo::MINIMUM_SCORE . ' and at most ' . Bingo::MAXIMUM_SCORE . '.');
                }
            }

            if ($entries !== [] && ! WordList::query()->whereNotNull('effective_date')->exists()) {
                $validator->errors()->add('bingos', 'There is no word list to check bingos against, so none can be entered yet.');
            }
        }];
    }

    public function player(): Player
    {
        return Player::query()->findOrFail($this->integer('player_id'));
    }

    public function night(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->string('date')->toString());
    }

    /**
     * @return list<array{opponent_id: int, player_score: int, opponent_score: int}>
     */
    public function gameRows(): array
    {
        return array_values(array_map(fn (array $row): array => [
            'opponent_id'    => (int) $row['opponent_id'],
            'player_score'   => (int) $row['player_score'],
            'opponent_score' => (int) $row['opponent_score'],
        ], $this->validated('games')));
    }

    /**
     * @return list<array{word: string, score: int|null}>
     */
    public function bingoEntries(): array
    {
        return array_map(
            fn (array $entry): array => ['word' => (string) $entry['word'], 'score' => $entry['score']],
            ParseBingoList::parse($this->validated('bingos')),
        );
    }
}
