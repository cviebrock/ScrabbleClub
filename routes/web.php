<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\BingoStatisticsController;
use App\Http\Controllers\ClubStatisticsController;
use App\Http\Controllers\GameNightController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\NewPasswordController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasswordResetLinkController;
use App\Http\Controllers\PlayerBingoController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\PlayerGameController;
use App\Http\Controllers\PlayerRatingController;
use App\Http\Controllers\PlayerVersusController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\ResourceDownloadController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WordListController;
use App\Models\Page;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('/players', [PlayerController::class, 'index'])->name('players.index');
Route::prefix('players/{player}')->whereNumber('player')->group(function () {
    Route::get('/', [PlayerController::class, 'show'])->name('players.show');
    Route::get('/games', PlayerGameController::class)->name('players.games');
    Route::get('/bingos', PlayerBingoController::class)->name('players.bingos');
    Route::get('/ratings', PlayerRatingController::class)->name('players.ratings');
    Route::get('/versus/{opponent}', PlayerVersusController::class)->whereNumber('opponent')->name('players.versus');
});

Route::get('/club/{year?}', ClubStatisticsController::class)->where('year', '\d{4}')->name('club');
Route::get('/club/summary/{date}', [GameNightController::class, 'show'])
    ->where('date', '\d{4}-\d{2}-\d{2}')->name('club.summary');
Route::get('/bingo', BingoStatisticsController::class)->name('bingos.index');

Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{news}/{slug?}', [NewsController::class, 'show'])->whereNumber('news')->name('news.show');

Route::get('/resources', [ResourceController::class, 'index'])->name('resources.index');
Route::get('/resources/{resource}/download', ResourceDownloadController::class)->whereNumber('resource')->name('resources.download');

Route::get('/wordlists', [WordListController::class, 'index'])->name('word-lists.index');
Route::get('/wordlists/stem/{stem}', [WordListController::class, 'stem'])->where('stem', '[A-Za-z]{5,7}')->name('word-lists.stem');

// Addresses used by the old site.
Route::permanentRedirect('/about/resources', '/resources');
Route::permanentRedirect('/logout', '/');
Route::get('/download/{resource}/{token}/{name}', [LegacyRedirectController::class, 'download'])
    ->whereNumber('resource')->where('name', '.*');

// The old site's automatic /controller/action/id addresses. Query strings (?year=, ?page=) are kept.
Route::get('/players/details/{player}', [LegacyRedirectController::class, 'player'])->whereNumber('player')->defaults('to', 'players.show');
Route::get('/players/games/{player}', [LegacyRedirectController::class, 'player'])->whereNumber('player')->defaults('to', 'players.games');
Route::get('/players/bingos/{player}', [LegacyRedirectController::class, 'player'])->whereNumber('player')->defaults('to', 'players.bingos');
Route::get('/players/ratings/{player}', [LegacyRedirectController::class, 'player'])->whereNumber('player')->defaults('to', 'players.ratings');
Route::get('/news/item/{news}/{slug?}', [LegacyRedirectController::class, 'news'])->whereNumber('news');
Route::get('/home/login', [LegacyRedirectController::class, 'to'])->defaults('to', 'login');
Route::get('/home/index', [LegacyRedirectController::class, 'to'])->defaults('to', 'home');
Route::get('/home', [LegacyRedirectController::class, 'to'])->defaults('to', 'home');
Route::get('/players/index', [LegacyRedirectController::class, 'to'])->defaults('to', 'players.index');
Route::get('/club/index', [LegacyRedirectController::class, 'to'])->defaults('to', 'club');
Route::get('/bingo/index', [LegacyRedirectController::class, 'to'])->defaults('to', 'bingos.index');
Route::get('/news/index', [LegacyRedirectController::class, 'to'])->defaults('to', 'news.index');
Route::get('/wordlists/index', [LegacyRedirectController::class, 'to'])->defaults('to', 'word-lists.index');
Route::get('/about/index', [LegacyRedirectController::class, 'to'])->defaults('to', 'about');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::resource('players', Admin\PlayerController::class)->except('show');
        Route::resource('news', Admin\NewsController::class)->except('show');

        Route::resource('resource-groups', Admin\ResourceGroupController::class)->except('show');
        Route::patch('resource-groups/{resource_group}/move/{direction}', [Admin\ResourceGroupController::class, 'move'])
            ->where('direction', 'up|down')->name('resource-groups.move');
        Route::resource('resource-groups.resources', Admin\ResourceController::class)->shallow()->except(['index', 'show']);
        Route::patch('resources/{resource}/move/{direction}', [Admin\ResourceController::class, 'move'])
            ->where('direction', 'up|down')->name('resources.move');

        Route::get('games/date/{date}', [Admin\GameController::class, 'night'])->where('date', '\d{4}-\d{2}-\d{2}')->name('games.night');
        Route::get('games/date/{date}/ratings', [Admin\GameRatingController::class, 'show'])->where('date', '\d{4}-\d{2}-\d{2}')->name('games.ratings');
        Route::post('games/date/{date}/ratings', [Admin\GameRatingController::class, 'update'])->where('date', '\d{4}-\d{2}-\d{2}')->name('games.ratings.update');
        Route::post('games/{game}/match', [Admin\GameController::class, 'match'])->name('games.match');
        Route::resource('games', Admin\GameController::class)->except('show');

        Route::get('housekeeping', [Admin\HousekeepingController::class, 'index'])->name('housekeeping');
        Route::get('housekeeping/bingos/{year?}', [Admin\HousekeepingController::class, 'exportBingos'])->whereNumber('year')->name('housekeeping.bingos');

        Route::get('pages/{page:uri}/edit', [Admin\PageController::class, 'edit'])->whereIn('page', Page::EDITABLE)->name('pages.edit');
        Route::put('pages/{page:uri}', [Admin\PageController::class, 'update'])->whereIn('page', Page::EDITABLE)->name('pages.update');

        Route::get('word-lists', [Admin\WordListController::class, 'index'])->name('word-lists.index');
        Route::post('word-lists', [Admin\WordListController::class, 'store'])->name('word-lists.store');
        Route::delete('word-lists/{wordList}', [Admin\WordListController::class, 'destroy'])->name('word-lists.destroy');
        Route::get('word-lists/review/{token}', [Admin\WordListController::class, 'review'])->name('word-lists.review');
        Route::post('word-lists/review/{token}', [Admin\WordListController::class, 'confirm'])->name('word-lists.confirm');
        Route::delete('word-lists/review/{token}', [Admin\WordListController::class, 'cancel'])->name('word-lists.cancel');

        Route::resource('bingos', Admin\BingoController::class)->only(['index', 'edit', 'update', 'destroy']);
    });
});

// Keep this last: it is a catch-all for administrator-managed pages such as the privacy policy.
Route::get('/{page:uri}', [PageController::class, 'show'])
    ->where('page', '[a-z0-9-]+')
    ->name('pages.show');
