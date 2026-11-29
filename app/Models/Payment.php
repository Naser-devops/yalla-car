<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $hidden = ['idempotency_key', 'provider_transaction_id', 'stripe_checkout_session_id', 'stripe_payment_intent_id', 'checkout_url', 'conversion_snapshot'];

    protected function casts(): array
    {
        return [
            'checkout_expires_at' => 'datetime',
            'conversion_snapshot' => 'array',
            'charge_amount_minor' => 'integer',
            'amount' => 'decimal:3',
            'paid_at' => 'datetime',
            'failed_at' => 'datetime',
            'status' => PaymentStatus::class,
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'payment_id');
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
