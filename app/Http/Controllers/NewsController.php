<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class NewsController extends Controller
{
    public function index(): View
    {
        return view('news.index', [
            'news' => News::query()->active()->with('author')->latest('date')->latest('id')->paginate(5),
        ]);
    }

    /**
     * Inactive items are only visible to administrators. A missing or wrong slug is
     * corrected with a permanent redirect to the canonical address.
     */
    public function show(News $news, ?string $slug = null): View|RedirectResponse
    {
        abort_unless($news->is_active || auth()->check(), 404);

        if ($slug !== $news->slug) {
            return redirect()->route('news.show', [$news, $news->slug], 301);
        }

        return view('news.show', ['news' => $news->load('author')]);
    }
}
