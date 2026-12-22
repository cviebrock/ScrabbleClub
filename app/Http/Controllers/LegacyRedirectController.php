<?php

namespace App\Http\Controllers;

use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Permanent redirects from addresses used by the old Laravel 3 site.
 */
class LegacyRedirectController extends Controller
{
    public function download(Resource $resource): RedirectResponse
    {
        return redirect()->route('resources.download', $resource, 301);
    }

    /**
     * /players/details/12, /players/games/12 and so on: the route to use is the route's `to` default.
     */
    public function player(Request $request, string $player): RedirectResponse
    {
        return $this->permanently($request, ['player' => $player]);
    }

    public function news(Request $request, string $news, ?string $slug = null): RedirectResponse
    {
        return $this->permanently($request, ['news' => $news, 'slug' => $slug], 'news.show');
    }

    /**
     * A page whose address has not changed apart from the old `/index` or `/home` part.
     */
    public function to(Request $request): RedirectResponse
    {
        return $this->permanently($request);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function permanently(Request $request, array $parameters = [], ?string $route = null): RedirectResponse
    {
        $route ??= (string) $request->route()?->defaults['to'];

        return redirect()->to(route($route, array_filter($parameters, fn (mixed $value): bool => $value !== null) + $request->query()), 301);
    }
}
