<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $hidden = ['driver_license_number'];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'daily_price' => 'decimal:3',
            'rental_amount' => 'decimal:3',
            'insurance_amount' => 'decimal:3',
            'insurance_excess' => 'decimal:3',
            'fees_amount' => 'decimal:3',
            'deposit_amount' => 'decimal:3',
            'total_price' => 'decimal:3',
            'commission_rate' => 'decimal:2',
            'commission_amount' => 'decimal:3',
            'approved_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'rejected_at' => 'datetime',
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'cancellation_fee' => 'decimal:3',
            'picked_up_at' => 'datetime',
            'returned_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'rental_terms_snapshot' => 'array',
            'status' => BookingStatus::class,
            'driver_license_number' => 'encrypted',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'car_id')->withTrashed();
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(CompanyAgreement::class, 'company_agreement_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by')->withTrashed();
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withTrashed();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class, 'booking_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'booking_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'booking_id');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(BookingInspection::class, 'booking_id');
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
