<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return $this->show(Page::query()->where('uri', 'about')->firstOrFail());
    }

    public function show(Page $page): View
    {
        return view('pages.show', ['page' => $page]);
    }
}
