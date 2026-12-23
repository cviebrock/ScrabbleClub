<?php

namespace App\Http\Controllers;

use App\Queries\SitemapUrls;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    private const string CACHE_KEY = 'page.sitemap';

    /** How long a built sitemap is reused. It lists every player and game night, so it is not built on each request. */
    private const int CACHE_MINUTES = 1440;

    public function __invoke(SitemapUrls $urls): Response
    {
        /** @var array{built_at: int, xml: string} $sitemap */
        $sitemap = Cache::remember(self::CACHE_KEY, now()->addMinutes(self::CACHE_MINUTES), fn (): array => [
            'built_at' => now()->getTimestamp(),
            'xml'      => view('sitemap', ['urls' => $urls->all()])->render(),
        ]);

        $age = now()->getTimestamp() - $sitemap['built_at'];

        return response($sitemap['xml'], 200, [
            'Content-Type'  => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'max-age=' . max(0, (self::CACHE_MINUTES + 5) * 60 - $age), // five minutes of overlap
            'Last-Modified' => Carbon::createFromTimestampUTC($sitemap['built_at'])->toRfc7231String(),
        ]);
    }
}
