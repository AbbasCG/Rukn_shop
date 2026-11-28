<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Newsletter extends Model
{
    public const LANGUAGES = ['nl', 'en', 'ar'];

    protected $fillable = ['subject', 'body', 'product_ids', 'status', 'recipients', 'sent_count', 'started_at', 'finished_at'];

    protected $casts = [
        'subject' => 'array',
        'body' => 'array',
        'product_ids' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    /**
     * Subject/body in a language; an empty language falls back to Dutch,
     * then English, then Arabic. Returns [text, language used].
     *
     * @return array{0: string, 1: string}
     */
    public function text(string $field, string $locale): array
    {
        $values = $this->{$field} ?? [];
        foreach (array_unique([$locale, 'nl', 'en', 'ar']) as $language) {
            if (filled($values[$language] ?? null)) {
                return [(string) $values[$language], $language];
            }
        }

        return ['', $locale];
    }

    /** The language a subscriber's copy is written in. */
    public function languageFor(string $locale): string
    {
        return $this->text('subject', $locale)[1];
    }

    public function products()
    {
        $ids = array_map('intval', $this->product_ids ?? []);

        return Product::whereIn('id', $ids)->where('is_active', true)->with(['images', 'variants'])->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))->values();
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }
}
