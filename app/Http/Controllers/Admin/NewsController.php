<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsRequest;
use App\Models\News;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class NewsController extends Controller
{
    public function index(): View
    {
        return view('admin.news.index', [
            'news' => News::query()->with('author')->orderByDesc('date')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.news.form', [
            'news'    => new News(['date' => today(), 'author_id' => auth()->id(), 'is_active' => true]),
            'authors' => $this->authors(),
        ]);
    }

    public function store(NewsRequest $request): RedirectResponse
    {
        $news = News::create($request->validated());

        return redirect()->route('admin.news.index')->with('success', "News item “{$news->title}” added.");
    }

    public function edit(News $news): View
    {
        return view('admin.news.form', ['news' => $news, 'authors' => $this->authors()]);
    }

    public function update(NewsRequest $request, News $news): RedirectResponse
    {
        $news->update($request->validated());

        return redirect()->route('admin.news.index')->with('success', "News item “{$news->title}” updated.");
    }

    public function destroy(News $news): RedirectResponse
    {
        $news->delete();

        return redirect()->route('admin.news.index')->with('success', "News item “{$news->title}” deleted.");
    }

    /**
     * @return array<int, string>
     */
    private function authors(): array
    {
        return User::query()->orderBy('name')->pluck('name', 'id')->all();
    }
}
