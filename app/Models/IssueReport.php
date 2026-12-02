<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A problem reported from the shop or the admin panel: what the person saw
 * (screenshot, optionally marked up) and what they wrote.
 */
class IssueReport extends Model
{
    /** Screenshots are private: stored on the local disk, shown to the owner only. */
    public const DISK = 'local';

    protected $fillable = [
        'user_id', 'email', 'description', 'ai_summary', 'ai_cause', 'ai_priority', 'screenshot_path', 'page_url',
        'viewport', 'user_agent', 'locale', 'read_at', 'resolved_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'resolved_at' => 'datetime',
        'ai_summary' => 'array',
        'ai_cause' => 'array',
    ];

    protected static function booted(): void
    {
        static::deleted(function (IssueReport $report) {
            if ($report->screenshot_path) {
                Storage::disk(self::DISK)->delete($report->screenshot_path);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }

    /** Name and address to show and answer: the account's, else what the guest left. */
    public function reporterName(): ?string
    {
        return $this->user?->name;
    }

    public function reporterEmail(): ?string
    {
        return $this->user?->email ?? $this->email;
    }
}
