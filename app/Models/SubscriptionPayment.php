<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPayment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED,
    ];

    protected $fillable = [
        'business_id',
        'business_subscription_id',
        'subscription_change_request_id',
        'amount',
        'currency',
        'payment_method',
        'provider',
        'reference',
        'status',
        'proof_of_payment_path',
        'submitted_at',
        'paid_at',
        'gateway_transaction_id',
        'gateway_response',
        'notes',
    ];

    protected static function booted(): void
    {
        static::deleting(function (SubscriptionPayment $payment) {
            throw new \LogicException(
                'Subscription payment records are retained and cannot be deleted.'
            );
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'submitted_at' => 'datetime',
            'paid_at' => 'datetime',
            'gateway_response' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(
            BusinessSubscription::class,
            'business_subscription_id'
        );
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(SubscriptionPaymentReview::class);
    }

    public function changeRequest(): BelongsTo
    {
        return $this->belongsTo(
            SubscriptionChangeRequest::class,
            'subscription_change_request_id'
        );
    }

}
