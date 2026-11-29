<?php

namespace App\Models;

use App\Enums\CompanyDocumentStatus;
use App\Enums\CompanyDocumentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CompanyDocument extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $hidden = ['document_number', 'file_path'];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
            'reviewed_at' => 'datetime',
            'superseded_at' => 'datetime',
            'type' => CompanyDocumentType::class,
            'status' => CompanyDocumentStatus::class,
            'document_number' => 'encrypted',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id')->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
