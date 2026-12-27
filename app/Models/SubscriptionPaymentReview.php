<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPaymentReview extends Model
{
    protected $fillable = [
        'subscription_payment_id',
        'reviewed_by',
        'reviewed_by_platform_staff_id',
        'decision',
        'reason',
        'previous_status',
        'new_status',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(
            SubscriptionPayment::class,
            'subscription_payment_id'
        );
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function platformStaffReviewer(): BelongsTo
    {
        return $this->belongsTo(PlatformStaff::class, 'reviewed_by_platform_staff_id');
    }
}
