<?php

namespace App\Models;

use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * An administrator-editable Markdown page, found by its `uri`.
 *
 * @property-read HtmlString $body_html
 */
#[Fillable(['uri', 'title', 'body'])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    private const HOME_CACHE_KEY = 'page.home';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::HOME_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::HOME_CACHE_KEY));
    }

    public static function home(): ?self
    {
        return Cache::rememberForever(
            self::HOME_CACHE_KEY,
            fn (): ?self => self::query()->where('uri', 'home')->first(),
        );
    }

    /**
     * Administrators write the pages, so raw HTML in the Markdown is allowed.
     *
     * @return Attribute<HtmlString, never>
     */
    protected function bodyHtml(): Attribute
    {
        return Attribute::get(
            fn (): HtmlString => new HtmlString(Str::markdown($this->body, ['html_input' => 'allow'])),
        );
    }
}
