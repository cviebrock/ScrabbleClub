<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    /**
     * Administration has no landing page of its own: go to the first section that exists.
     */
    public function __invoke(): RedirectResponse
    {
        foreach (['admin.players.index', 'admin.games.index', 'admin.news.index'] as $route) {
            if (Route::has($route)) {
                return redirect()->route($route);
            }
        }

        return redirect()->route('home')->with('info', 'There is nothing to administer yet.');
    }
}
