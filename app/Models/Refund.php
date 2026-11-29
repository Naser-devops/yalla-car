<?php

namespace App\Models;

use App\Enums\RefundStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Refund extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $hidden = ['idempotency_key', 'provider_refund_id'];

    protected function casts(): array
    {
        return [
            'charge_amount_minor' => 'integer',
            'amount' => 'decimal:3',
            'initiated_at' => 'datetime',
            'processed_at' => 'datetime',
            'status' => RefundStatus::class,
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by')->withTrashed();
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
