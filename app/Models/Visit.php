<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/** One anonymous page view or shop event (see App\Support\VisitTracker). */
class Visit extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    /** Kept this long for year-on-year comparisons; nothing in it identifies a person. */
    public const KEEP_MONTHS = 25;

    protected $guarded = ['id'];

    // "day" stays a plain Y-m-d string: a date cast would store a time too
    // on SQLite and break the whereBetween() on days.
    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function prunable(): Builder
    {
        return static::where('day', '<', now()->subMonths(self::KEEP_MONTHS)->toDateString());
    }
}
