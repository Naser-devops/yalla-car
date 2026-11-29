<?php

namespace App\Models;

use App\Enums\CarCategory;
use App\Enums\CarFuelType;
use App\Enums\CarStatus;
use App\Enums\CarTransmission;
use App\Enums\CarVerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Car extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['brand', 'model', 'year', 'registration_number', 'category', 'transmission', 'fuel_type', 'seats', 'daily_price', 'deposit_amount', 'insurance_description', 'insurance_excess', 'mandatory_fee', 'mileage_limit', 'fuel_policy', 'cancellation_policy', 'pickup_city', 'pickup_location', 'description'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'daily_price' => 'decimal:3',
            'deposit_amount' => 'decimal:3',
            'insurance_excess' => 'decimal:3',
            'mandatory_fee' => 'decimal:3',
            'category' => CarCategory::class,
            'transmission' => CarTransmission::class,
            'fuel_type' => CarFuelType::class,
            'status' => CarStatus::class,
            'verification_status' => CarVerificationStatus::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id')->withTrashed();
    }

    public function images(): HasMany
    {
        return $this->hasMany(CarImage::class, 'car_id')->orderBy('position')->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CarDocument::class, 'car_id');
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 'car_feature');
    }

    public function unavailabilities(): HasMany
    {
        return $this->hasMany(CarUnavailability::class, 'car_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'car_id');
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
