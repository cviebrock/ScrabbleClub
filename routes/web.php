<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');

// Keep this last: it is a catch-all for administrator-managed pages such as the privacy policy.
Route::get('/{page:uri}', [PageController::class, 'show'])
    ->where('page', '[a-z0-9-]+')
    ->name('pages.show');
