<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessSubscription extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_TRIALING = 'trialing';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_SUSPENDED = 'suspended';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_TRIALING,
        self::STATUS_ACTIVE,
        self::STATUS_OVERDUE,
        self::STATUS_EXPIRED,
        self::STATUS_CANCELLED,
        self::STATUS_SUSPENDED,
    ];

    protected $fillable = [
        'business_id',
        'subscription_plan_id',
        'plan_name',
        'status',
        'price',
        'currency',
        'billing_interval',
        'trial_ends_at',
        'starts_at',
        'current_period_starts_at',
        'current_period_ends_at',
        'next_billing_at',
        'grace_ends_at',
        'cancelled_at',
        'ended_at',
        'features_snapshot',
        'limits_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:4',
            'trial_ends_at' => 'datetime',
            'starts_at' => 'datetime',
            'current_period_starts_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'next_billing_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'ended_at' => 'datetime',
            'features_snapshot' => 'array',
            'limits_snapshot' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }
}
