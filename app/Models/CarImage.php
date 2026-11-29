<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CarImage extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $hidden = ['path'];

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'car_id')->withTrashed();
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
