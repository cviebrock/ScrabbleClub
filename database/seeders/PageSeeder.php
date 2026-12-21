<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Creates the standard pages if they are missing. It never overwrites a page that
 * administrators have edited, so it is safe to run in production.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $uri => $page) {
            Page::firstOrCreate(['uri' => $uri], $page);
        }
    }

    /**
     * @return array<string, array{title: string, body: string}>
     */
    private function pages(): array
    {
        return [
            'home' => [
                'title' => 'Winnipeg Scrabble® Club #498',
                'body' => <<<'MD'
The Winnipeg Scrabble® Club meets every Thursday evening 6:15 – 10:00 p.m. at the Canadian Mennonite University - South Campus, Room C09, 600 Shaftsbury Boulevard, Winnipeg, MB. [Find out more …](/about)
MD,
            ],
            'about' => [
                'title' => 'About the Club',
                'body' => <<<'MD'
## Location

Winnipeg Scrabble® Club #498 is a member of the [North American Scrabble® Players Association](http://www.scrabbleplayers.org/) (NASPA).

The club meets every Thursday evening 6:15 – 10:00 p.m. at the Canadian Mennonite University - South Campus, Room C09, 600 Shaftsbury Boulevard, Winnipeg, MB (on the south-west corner of Grant and Shaftsbury).

Parking is available in the "N" lot of the campus. The university is also served by [Winnipeg Transit](http://winnipegtransit.com/en/routes/find?location=600+shaftsbury&location_id=&commit=Submit).

## Club Rules

- There are no membership requirements. Fee is $4.00 per night or $40.00 for ten nights.
- North American Scrabble® Players Association rules are followed, but are relaxed for new players.
- Clocks are used with each player getting 25 minutes for their turns in the game.
- A computer word judge (e.g. [Zyzzyva](http://zyzzyva.net/)) or dictionaries are consulted when a play is challenged.
- New players have the option of being provided with a list of allowable 2- and 3-letter words, until they are comfortable playing without it.
- Usually 4 games are played per night, with the last 3 games being a round-robin format.
- Tournament quality equipment is provided, plus some players bring their own.
- A fragrance-free environment is encouraged.

Officially sanctioned (NASPA rated) tournaments are held once a year. NASPA requires a membership fee of $30 US upon entering a sanctioned tournament.

## Contact

For more information contact any of the following:

- Julie Kading at 204-257-4742 or [jkading@shaw.ca](mailto:jkading@shaw.ca)
- Blair Rutter at 204-298-6961 or [blairrutter@shaw.ca](mailto:blairrutter@shaw.ca)
MD,
            ],
            'privacy' => [
                'title' => 'Privacy Policy',
                'body' => 'The privacy policy for this site has not been written yet.',
            ],
        ];
    }
}
