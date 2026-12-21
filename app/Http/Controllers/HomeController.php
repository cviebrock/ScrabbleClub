<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Page;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'page' => Page::home(),
            'news' => News::query()->active()->with('author')->latest('date')->latest('id')->limit(3)->get(),
        ]);
    }
}
