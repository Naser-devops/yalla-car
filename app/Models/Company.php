<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'registration_number', 'founded_year', 'declared_fleet_size', 'email', 'phone', 'city', 'address', 'description'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'offered_commission_rate' => 'decimal:2',
            'approved_at' => 'datetime',
            'suspended_at' => 'datetime',
            'status' => CompanyStatus::class,
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CompanyDocument::class, 'company_id');
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(CompanyAgreement::class, 'company_id');
    }

    public function bankAccount(): HasOne
    {
        return $this->hasOne(CompanyBankAccount::class, 'company_id');
    }

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class, 'company_id');
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
