<?php

namespace App\Support\LegacyImport;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Pure conversions from an old row to a new row. No database access.
 */
class LegacyTransformer
{
    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function player(array $row): array
    {
        $email = trim((string) ($row['email'] ?? ''));

        return [
            'id'        => (int) $row['id'],
            'firstname' => trim((string) $row['firstname']),
            'lastname'  => trim((string) $row['lastname']),
            'email'     => $email === '' ? null : $email,
            ...$this->timestamps($row),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function game(array $row): array
    {
        $playerScore = (int) $row['player_score'];
        $opponentScore = (int) $row['opponent_score'];

        return [
            'id'               => (int) $row['id'],
            'date'             => $this->date($row['date']),
            'player_id'        => (int) $row['player_id'],
            'opponent_id'      => (int) $row['opponent_id'],
            'player_score'     => $playerScore,
            'opponent_score'   => $opponentScore,
            'spread'           => $playerScore - $opponentScore,
            'matching_game_id' => null,
            ...$this->timestamps($row),
        ];
    }

    /**
     * The partner the old row pointed at, or null for "no partner" (the old 0).
     *
     * @param  array<string, mixed>  $row
     */
    public function legacyMatchingGameId(array $row): ?int
    {
        $id = (int) ($row['matching_game'] ?? 0);

        return $id > 0 ? $id : null;
    }

    /**
     * `is_valid` is null when the old value was null and must be worked out from the word lists.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function bingo(array $row): array
    {
        return [
            'id'        => (int) $row['id'],
            'date'      => $this->date($row['date']),
            'player_id' => (int) $row['player_id'],
            'word'      => mb_strtolower(trim((string) $row['word'])),
            'score'     => $row['score'] === null ? null : (int) $row['score'],
            'is_valid'  => $row['valid'] === null ? null : (bool) $row['valid'],
            ...$this->timestamps($row),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function news(array $row): array
    {
        $album = trim((string) ($row['fb_album'] ?? ''));

        return [
            'id'        => (int) $row['id'],
            'date'      => $this->date($row['date']),
            'title'     => (string) $row['title'],
            'body'      => (string) $row['body'],
            'author_id' => (int) $row['author_id'],
            'is_active' => (bool) $row['active'],
            'fb_album'  => in_array($album, ['', '0'], true) ? null : $album,
            ...$this->timestamps($row),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function page(array $row): array
    {
        $uri = trim((string) $row['url'], " /\t");
        $body = (string) $row['body'];

        if ($uri === '') {
            // The site now adds the "Find out more" link to the about page itself.
            $body = rtrim(preg_replace('/\s*\[Find out more[^\]]*\]\(\/?about\/?\)\s*$/u', '', $body) ?? $body);
        }

        return [
            'id'    => (int) $row['id'],
            'uri'   => $uri === '' ? 'home' : $uri,
            'title' => (string) $row['title'],
            'body'  => $body,
            ...$this->timestamps($row),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function rating(array $row): array
    {
        return [
            'id'                      => (int) $row['id'],
            'player_id'               => (int) $row['player_id'],
            'date'                    => $this->date($row['date'], nullable: true),
            'starting_rating'         => $row['starting_rating'],
            'games_played'            => $row['games_played'],
            'games_won'               => $row['games_won'],
            'total_opponents_ratings' => $row['total_opp_ratings'],
            'k_factor'                => $row['kfactor'],
            'expected_wins'           => $row['expected_wins'],
            'performance_rating'      => $row['performance_rating'],
            'ending_rating'           => $row['ending_rating'],
            ...$this->timestamps($row),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function resourceGroup(array $row): array
    {
        return [
            'id'         => (int) $row['id'],
            'name'       => (string) $row['title'],
            'sort_order' => (int) $row['sort_order'],
            'is_private' => (bool) $row['private'],
            ...$this->timestamps($row),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function resource(array $row): array
    {
        return [
            'id'                => (int) $row['id'],
            'resource_group_id' => (int) $row['resourcegroup_id'],
            'title'             => (string) $row['title'],
            'description'       => (string) ($row['description'] ?? ''),
            'url'               => (string) $row['url'],
            'sort_order'        => (int) $row['sort_order'],
            'is_active'         => (bool) $row['active'],
            ...$this->timestamps($row),
        ];
    }

    /**
     * A placeholder-free `Y-m-d`: MySQL zero dates become null (or an error when required).
     */
    public function date(mixed $value, bool $nullable = false): ?string
    {
        $value = $value === null ? '' : trim((string) $value);

        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return $nullable ? null : throw new LegacyImportException('A required date is empty or a zero date.');
        }

        return CarbonImmutable::parse($value)->toDateString();
    }

    /**
     * Zero or missing timestamps fall back to now.
     *
     * @param  array<string, mixed>  $row
     * @return array{created_at: string, updated_at: string}
     */
    public function timestamps(array $row): array
    {
        $now = now()->toDateTimeString();
        $created = $this->timestamp($row['created_at'] ?? null) ?? $now;

        return ['created_at' => $created, 'updated_at' => $this->timestamp($row['updated_at'] ?? null) ?? $created];
    }

    private function timestamp(mixed $value): ?string
    {
        $value = $value === null ? '' : trim((string) $value);

        return ($value === '' || str_starts_with($value, '0000-00-00')) ? null : CarbonImmutable::parse($value)->toDateTimeString();
    }

    /**
     * A random, unusable password hash for administrators created by the import.
     */
    public function unusablePassword(): string
    {
        return bcrypt(Str::random(48));
    }
}
