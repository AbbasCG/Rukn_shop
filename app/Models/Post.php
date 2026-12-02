<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * A blog article in Dutch, English and Arabic. Texts are {nl, en, ar};
 * a missing language falls back to Dutch.
 */
class Post extends Model
{
    public const LOCALES = ['nl', 'en', 'ar'];

    protected $fillable = ['slug', 'title', 'excerpt', 'body', 'product_ids', 'published_at'];

    protected $casts = [
        'title' => 'array',
        'excerpt' => 'array',
        'body' => 'array',
        'product_ids' => 'array',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // The footer shows the blog link only when something is published.
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('blog:has-posts'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('blog:has-posts'));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function text(string $field, ?string $locale = null): string
    {
        $values = (array) ($this->{$field} ?? []);
        $value = $values[$locale ?? app()->getLocale()] ?? null;

        return trim((string) (filled($value) ? $value : ($values['nl'] ?? '')));
    }

    /** Whether this language was written (not only the Dutch fallback). */
    public function hasLanguage(string $locale): bool
    {
        return filled(($this->title ?? [])[$locale] ?? null) && filled(($this->body ?? [])[$locale] ?? null);
    }

    /**
     * The body as safe HTML: paragraphs separated by a blank line, lines
     * starting with "## " as headings and "- " as list items. Everything
     * is escaped first, so no HTML from the text gets through.
     */
    public function bodyHtml(?string $locale = null): HtmlString
    {
        $blocks = preg_split('/\R{2,}/u', $this->text('body', $locale)) ?: [];
        $html = collect($blocks)->map(function (string $block) {
            $block = trim($block);
            if ($block === '') {
                return '';
            }
            if (str_starts_with($block, '## ')) {
                return '<h2>' . e(trim(substr($block, 3))) . '</h2>';
            }
            $lines = preg_split('/\R/u', $block);
            if (collect($lines)->every(fn ($l) => str_starts_with(trim($l), '- '))) {
                return '<ul>' . collect($lines)->map(fn ($l) => '<li>' . e(trim(substr(trim($l), 2))) . '</li>')->implode('') . '</ul>';
            }

            return '<p>' . nl2br(e($block), false) . '</p>';
        })->implode("\n");

        return new HtmlString($html);
    }

    /** Reading time in minutes (about 200 words a minute). */
    public function readingMinutes(?string $locale = null): int
    {
        return max(1, (int) round(count(preg_split('/\s+/u', $this->text('body', $locale))) / 200));
    }

    /** @return Collection<int, Product> the linked products that are still for sale, in order */
    public function products(): Collection
    {
        $ids = array_map('intval', (array) $this->product_ids);
        if (! $ids) {
            return collect();
        }

        return Product::where('is_active', true)->whereIn('id', $ids)->with(['category', 'images', 'variants'])->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids, true))->values();
    }
}
