<?php

namespace Tests\Unit;

use App\Support\LegacyImport\LegacyImportException;
use App\Support\LegacyImport\LegacyTransformer;
use PHPUnit\Framework\TestCase;

class LegacyTransformerTest extends TestCase
{
    public function test_players_are_trimmed_and_blank_emails_become_null(): void
    {
        $player = (new LegacyTransformer)->player([
            'id'         => '3', 'firstname' => 'Debra ', 'lastname' => ' Smith', 'email' => '',
            'created_at' => '0000-00-00 00:00:00', 'updated_at' => null,
        ]);

        $this->assertSame('Debra', $player['firstname']);
        $this->assertSame('Smith', $player['lastname']);
        $this->assertNull($player['email']);
        $this->assertNotSame('0000-00-00 00:00:00', $player['created_at']);
    }

    public function test_games_recalculate_the_spread_and_clear_the_partner(): void
    {
        $transformer = new LegacyTransformer;
        $row = [
            'id'           => 1, 'date' => '2024-04-25', 'player_id' => 18, 'opponent_id' => 129,
            'player_score' => 298, 'opponent_score' => 224, 'spread' => 99, 'matching_game' => 0,
        ];

        $game = $transformer->game($row);

        $this->assertSame(74, $game['spread']);
        $this->assertNull($game['matching_game_id']);
        $this->assertNull($transformer->legacyMatchingGameId($row));
        $this->assertSame(7, $transformer->legacyMatchingGameId([...$row, 'matching_game' => '7']));
    }

    public function test_a_zero_date_is_an_error_when_required_and_null_when_optional(): void
    {
        $transformer = new LegacyTransformer;

        $this->assertNull($transformer->date('0000-00-00', nullable: true));
        $this->assertSame('2013-01-01', $transformer->date('2013-01-01 00:00:00'));

        $this->expectException(LegacyImportException::class);
        $transformer->date('0000-00-00');
    }

    public function test_bingos_keep_a_null_validity_and_lowercase_the_word(): void
    {
        $bingo = (new LegacyTransformer)->bingo([
            'id' => 1, 'date' => '2012-02-09', 'player_id' => 15, 'word' => 'Cautions', 'score' => null, 'valid' => null,
        ]);

        $this->assertSame('cautions', $bingo['word']);
        $this->assertNull($bingo['is_valid']);
        $this->assertNull($bingo['score']);
    }

    public function test_news_dates_lose_their_time_and_blank_albums_become_null(): void
    {
        $transformer = new LegacyTransformer;
        $row = ['id' => 1, 'date' => '2013-01-01 18:30:00', 'title' => 'T', 'body' => 'B', 'author_id' => 20, 'active' => 1, 'fb_album' => '0'];

        $news = $transformer->news($row);

        $this->assertSame('2013-01-01', $news['date']);
        $this->assertNull($news['fb_album']);
        $this->assertTrue($news['is_active']);
        $this->assertSame('12345', $transformer->news([...$row, 'fb_album' => '12345'])['fb_album']);
    }

    public function test_page_urls_become_uris(): void
    {
        $transformer = new LegacyTransformer;
        $row = ['id' => 1, 'title' => 'T', 'body' => 'B'];

        $this->assertSame('home', $transformer->page([...$row, 'url' => '/'])['uri']);
        $this->assertSame('home', $transformer->page([...$row, 'url' => ''])['uri']);
        $this->assertSame('about', $transformer->page([...$row, 'url' => '/about/'])['uri']);
    }

    public function test_the_find_out_more_link_is_dropped_from_the_home_page_body_only(): void
    {
        $transformer = new LegacyTransformer;
        $row = ['id' => 1, 'title' => 'T', 'created_at' => '2020-01-01 00:00:00', 'updated_at' => '2020-01-01 00:00:00'];

        $this->assertSame('We meet on Thursdays.', $transformer->page([...$row, 'url' => '/', 'body' => 'We meet on Thursdays. [Find out more …](/about)'])['body']);
        $this->assertSame('See [Find out more …](/about)', $transformer->page([...$row, 'url' => 'other', 'body' => 'See [Find out more …](/about)'])['body']);
    }

    public function test_rating_and_resource_columns_are_renamed(): void
    {
        $transformer = new LegacyTransformer;

        $rating = $transformer->rating([
            'id'                 => 1, 'player_id' => 2, 'date' => '0000-00-00', 'starting_rating' => 1200, 'games_played' => 4,
            'games_won'          => '2.00', 'total_opp_ratings' => 4800, 'kfactor' => 30, 'expected_wins' => '2.00',
            'performance_rating' => 1200, 'ending_rating' => 1200,
        ]);
        $this->assertSame(4800, $rating['total_opponents_ratings']);
        $this->assertSame(30, $rating['k_factor']);
        $this->assertNull($rating['date']);

        $resource = $transformer->resource([
            'id'     => 1, 'resourcegroup_id' => 3, 'title' => 'T', 'description' => null, 'url' => 'file://abc/x.pdf',
            'active' => 1, 'sort_order' => 2,
        ]);
        $this->assertSame(3, $resource['resource_group_id']);
        $this->assertSame('', $resource['description']);
        $this->assertTrue($resource['is_active']);

        $group = $transformer->resourceGroup(['id' => 1, 'title' => 'Links', 'sort_order' => 1, 'private' => 1]);
        $this->assertSame('Links', $group['name']);
        $this->assertTrue($group['is_private']);
    }
}
