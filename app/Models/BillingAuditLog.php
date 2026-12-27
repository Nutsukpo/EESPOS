<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingAuditLog extends Model
{
    protected $fillable = [
        'actor_id',
        'platform_staff_id',
        'business_id',
        'action',
        'target_type',
        'target_id',
        'before_values',
        'after_values',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'before_values' => 'array',
            'after_values' => 'array',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function staffActor(): BelongsTo
    {
        return $this->belongsTo(PlatformStaff::class, 'platform_staff_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
