<?php

namespace App\Models;

use App\Enums\CarDocumentStatus;
use App\Enums\CarDocumentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CarDocument extends Model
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
            'type' => CarDocumentType::class,
            'status' => CarDocumentStatus::class,
            'document_number' => 'encrypted',
        ];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'car_id')->withTrashed();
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
