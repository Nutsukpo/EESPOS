<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionChangeRequest extends Model
{
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_PAYMENT_PENDING = 'payment_pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'business_id',
        'current_subscription_id',
        'requested_plan_id',
        'plan_name',
        'price',
        'currency',
        'billing_interval',
        'features_snapshot',
        'limits_snapshot',
        'status',
        'reviewed_by_platform_staff_id',
        'reviewed_at',
        'review_reason',
        'resulting_subscription_id',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:4',
            'features_snapshot' => 'array',
            'limits_snapshot' => 'array',
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function currentSubscription(): BelongsTo
    {
        return $this->belongsTo(
            BusinessSubscription::class,
            'current_subscription_id'
        );
    }

    public function requestedPlan(): BelongsTo
    {
        return $this->belongsTo(
            SubscriptionPlan::class,
            'requested_plan_id'
        );
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(
            PlatformStaff::class,
            'reviewed_by_platform_staff_id'
        );
    }

    public function resultingSubscription(): BelongsTo
    {
        return $this->belongsTo(
            BusinessSubscription::class,
            'resulting_subscription_id'
        );
    }

    public function payments(): HasMany
    {
        return $this->hasMany(
            SubscriptionPayment::class,
            'subscription_change_request_id'
        );
    }

}
