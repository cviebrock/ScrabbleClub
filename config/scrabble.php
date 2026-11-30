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
     * The current word list in use by the club.
     */
    'current_word_list' => env('SCRABBLE_CURRENT_WORD_LIST', 'wow24'),

    /*
     * The initial rating assigned to new players.
     */
    'initial_rating' => env('SCRABBLE_INITIAL_RATING', 1000),
];
