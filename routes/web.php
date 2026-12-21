<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\NewPasswordController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasswordResetLinkController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\ResourceDownloadController;
use App\Http\Controllers\WordListController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');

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
    });
});

// Keep this last: it is a catch-all for administrator-managed pages such as the privacy policy.
Route::get('/{page:uri}', [PageController::class, 'show'])
    ->where('page', '[a-z0-9-]+')
    ->name('pages.show');
