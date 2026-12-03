<?php

namespace App\Models;

use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * T-005: one funnel step. Written by App\Services\Analytics\FunnelTracker only.
 */
class FunnelEvent extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $fillable = ['name', 'customer_id', 'visitor', 'item_type', 'item_id', 'props', 'created_at'];

    protected $casts = [
        'props'      => 'array',
        'created_at' => 'datetime',
    ];

    /** Kept 400 days so the weekly report can compare with the same week last year. */
    public function prunable()
    {
        return static::where('created_at', '<', now()->subDays(400));
    }
}
