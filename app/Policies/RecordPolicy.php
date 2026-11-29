<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class RecordPolicy
{
    public function manage(User $user, Model $record): bool
    {
        if ($user->role === UserRole::ADMIN) {
            return true;
        }
        if ($record instanceof Company) {
            return $record->owner_id === $user->id;
        }
        if ($record instanceof Car) {
            return $record->company?->owner_id === $user->id;
        }
        if ($record instanceof Booking) {
            return $record->user_id === $user->id || $record->car?->company?->owner_id === $user->id;
        }

        return false;
    }
}
