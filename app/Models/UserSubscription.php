<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSubscription extends Model
{
    protected $fillable = [
        'user_id', 'plan_id', 'paypal_subscription_id',
        'status', 'starts_at', 'ends_at', 'cancelled_at',
    ];

    protected $casts = [
        'starts_at'    => 'datetime',
        'ends_at'      => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function transactions()
    {
        return $this->hasMany(SubscriptionTransaction::class, 'subscription_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && (!$this->ends_at || $this->ends_at->copy()->addDays(self::GRACE_DAYS)->isFuture());
    }

    /**
     * T-108: a paid plan stays usable for this many days after ends_at, while PayPal retries a failed renewal.
     * subscription:sync moves ends_at to PayPal's next billing time after each payment.
     */
    public const GRACE_DAYS = 3;

    /**
     * Active = status active and not past ends_at + grace (Free has no ends_at). Cancelled plans stay active
     * until the paid period ends (cancelled_at set, status still active).
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()->subDays(self::GRACE_DAYS)));
    }

    public function isPaid(): bool
    {
        return (float) ($this->plan?->price ?? 0) > 0;
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}
