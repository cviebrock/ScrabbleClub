<?php

namespace App\Models;

use Database\Factories\NewsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * @property-read string $slug
 * @property-read HtmlString $body_html
 * @property-read HtmlString $summary_html
 */
#[Fillable(['date', 'title', 'body', 'author_id', 'is_active', 'fb_album'])]
class News extends Model
{
    /** @use HasFactory<NewsFactory> */
    use HasFactory;

    protected $table = 'news';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @param  Builder<News>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function slug(): Attribute
    {
        return Attribute::get(fn (): string => Str::slug($this->title));
    }

    /**
     * News is written by administrators only, so raw HTML in the Markdown is allowed
     * (existing items contain tags such as <strong>).
     *
     * @return Attribute<HtmlString, never>
     */
    protected function bodyHtml(): Attribute
    {
        return Attribute::get(fn (): HtmlString => self::renderMarkdown($this->body));
    }

    /**
     * The first two paragraphs of the body.
     *
     * @return Attribute<HtmlString, never>
     */
    protected function summaryHtml(): Attribute
    {
        return Attribute::get(function (): HtmlString {
            $paragraphs = preg_split('/\R{2,}/', trim($this->body)) ?: [];

            return self::renderMarkdown(implode("\n\n", array_slice($paragraphs, 0, 2)));
        });
    }

    /**
     * Whether the body has more than the two paragraphs shown in the summary.
     */
    public function hasMoreThanSummary(): bool
    {
        return count(preg_split('/\R{2,}/', trim($this->body)) ?: []) > 2;
    }

    private static function renderMarkdown(string $markdown): HtmlString
    {
        return new HtmlString(Str::markdown($markdown, ['html_input' => 'allow']));
    }
}
