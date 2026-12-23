<?php

namespace App\Models;

use Carbon\CarbonInterface;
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
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Node;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

/**
 * @property CarbonInterface $date
 * @property-read string $slug
 * @property-read HtmlString $body_html
 * @property-read HtmlString $summary_html
 */
#[Fillable(['date', 'title', 'body', 'author_id', 'is_active', 'fb_album'])]
class News extends Model
{
    /** @use HasFactory<NewsFactory> */
    use HasFactory;

    #[\Override]
    protected $table = 'news';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date'      => 'date',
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
     * The plain paragraphs the body opens with (at most two), for the archive and home page.
     * It stops at the first block that is not a paragraph, such as a heading or a list, so a
     * body that opens with a heading has an empty summary.
     *
     * @return Attribute<HtmlString, never>
     */
    protected function summaryHtml(): Attribute
    {
        return Attribute::get(function (): HtmlString {
            $html = '';

            foreach ($this->summaryBlocks() as $block) {
                $html .= self::htmlRenderer()->renderNodes([$block]);
            }

            return new HtmlString($html);
        });
    }

    /**
     * Whether the full article has anything that the summary does not show.
     */
    public function hasMoreThanSummary(): bool
    {
        $total = 0;

        foreach (self::parseMarkdown($this->body)->children() as $child) {
            $total++;
        }

        return $total > count($this->summaryBlocks());
    }

    /**
     * @return list<Node>
     */
    private function summaryBlocks(): array
    {
        $blocks = [];

        foreach (self::parseMarkdown($this->body)->children() as $child) {
            if (! $child instanceof Paragraph || count($blocks) === 2) {
                break;
            }

            $blocks[] = $child;
        }

        return $blocks;
    }

    private static function parseMarkdown(string $markdown): Document
    {
        return new MarkdownParser(self::environment())->parse($markdown);
    }

    private static function htmlRenderer(): HtmlRenderer
    {
        return new HtmlRenderer(self::environment());
    }

    private static function environment(): Environment
    {
        return new Environment(['html_input' => 'allow'])->addExtension(new CommonMarkCoreExtension);
    }

    private static function renderMarkdown(string $markdown): HtmlString
    {
        return new HtmlString(Str::markdown($markdown, ['html_input' => 'allow']));
    }
}
