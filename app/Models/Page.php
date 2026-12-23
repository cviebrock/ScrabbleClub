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
 * @property-read HtmlString|null $sidebar_html
 */
#[Fillable(['uri', 'title', 'body', 'sidebar'])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    /** The pages administrators can edit, in the order they are listed. */
    public const EDITABLE = ['home', 'about', 'privacy'];

    private const string HOME_CACHE_KEY = 'page.home';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::HOME_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::HOME_CACHE_KEY));
    }

    /**
     * The home page. Only its attributes are cached, because the cache does not store objects.
     */
    public static function home(): ?self
    {
        /** @var array<string, mixed>|null $attributes */
        $attributes = Cache::rememberForever(
            self::HOME_CACHE_KEY,
            fn (): ?array => self::query()->where('uri', 'home')->first()?->getAttributes(),
        );

        return $attributes === null ? null : (new self)->newFromBuilder($attributes);
    }

    /**
     * The body with some Markdown of the site's own added to the end of its last paragraph.
     */
    public function bodyHtmlWith(string $markdown): HtmlString
    {
        return self::renderMarkdown(rtrim($this->body) . ' ' . $markdown);
    }

    /**
     * Administrators write the pages, so raw HTML is allowed. That includes `<iframe>`, which the GitHub-flavoured
     * tag filter would otherwise escape, so that a map can be embedded; the other filtered tags stay blocked.
     */
    private static function renderMarkdown(string $markdown): HtmlString
    {
        return new HtmlString(Str::markdown($markdown, [
            'html_input'          => 'allow',
            'disallowed_raw_html' => [
                'disallowed_tags' => ['title', 'textarea', 'style', 'xmp', 'noembed', 'noframes', 'script', 'plaintext'],
            ],
        ]));
    }

    /**
     * Whether administrators may give the page a sidebar. The home page may not: the weekly summary uses that space.
     */
    public function allowsSidebar(): bool
    {
        return $this->uri !== 'home';
    }

    /**
     * The sidebar shown beside the body, or null when the page has none.
     *
     * @return Attribute<HtmlString|null, never>
     */
    protected function sidebarHtml(): Attribute
    {
        return Attribute::get(
            fn (): ?HtmlString => $this->allowsSidebar() && trim((string) $this->sidebar) !== ''
                ? self::renderMarkdown($this->sidebar)
                : null,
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
            fn (): HtmlString => self::renderMarkdown($this->body),
        );
    }
}
