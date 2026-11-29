<?php

namespace App\Models;

use App\Enums\CompanyBankAccountStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CompanyBankAccount extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $hidden = ['iban', 'account_holder_name'];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'status' => CompanyBankAccountStatus::class,
            'iban' => 'encrypted',
            'account_holder_name' => 'encrypted',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id')->withTrashed();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
