<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Str;

class NewsletterSubscriber extends Model
{
    use Prunable;

    protected $fillable = ['email', 'locale', 'user_id', 'token', 'confirmed_at', 'unsubscribed_at'];

    protected $casts = [
        'confirmed_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (NewsletterSubscriber $subscriber) {
            $subscriber->token ??= Str::random(40);
            $subscriber->email = Str::lower(trim($subscriber->email));
        });
    }

    /** Confirmed and not unsubscribed: these receive newsletters. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
    }

    public function isActive(): bool
    {
        return $this->confirmed_at !== null && $this->unsubscribed_at === null;
    }

    /** Never-confirmed sign-ups after 30 days, unsubscribed ones after 30 days. */
    public function prunable(): Builder
    {
        return static::query()->where(fn (Builder $q) => $q
            ->where(fn ($w) => $w->whereNull('confirmed_at')->where('created_at', '<', now()->subDays(30)))
            ->orWhere('unsubscribed_at', '<', now()->subDays(30)));
    }
}
