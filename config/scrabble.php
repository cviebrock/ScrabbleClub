<?php

return [
    /*
     * The name of the club.
     */
    'club_name' => env('SCRABBLE_CLUB_NAME', 'Scrabble Club'),

    /*
     * The first year the club started using this application.
     */
    'first_year' => env('SCRABBLE_FIRST_YEAR', 2012),

    /*
     * The current year.
     */
    'current_year' => (int) date('Y'),

    /*
     * The initial rating assigned to new players.
     */
    'initial_rating' => env('SCRABBLE_INITIAL_RATING', 1000),

    /*
     * Old player ids that become administrator users when the legacy data is imported.
     */
    'legacy_admin_player_ids' => [20, 29, 39, 73, 88],
];
