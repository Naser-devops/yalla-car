<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class RentalPeriod
{
    public static function fromSearch(Request $request): array
    {
        $data = $request->validate([
            'pickup' => ['nullable', 'string', 'regex:/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?$/D', 'date'],
            'return' => ['nullable', 'required_with:pickup', 'string', 'regex:/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?$/D', 'date'],
        ]);
        $start = isset($data['pickup']) ? self::parse($data['pickup']) : now()->timezone('Asia/Amman')->addDay()->setTime(10, 0)->utc();
        $end = isset($data['return']) ? self::parse($data['return']) : $start->copy()->addDay();
        if ($start->lte(now()->addMinutes(config('rental.response_minutes') + config('rental.payment_minutes'))) || $end->lte($start) || $start->diffInDays($end) > 365) {
            throw ValidationException::withMessages(['pickup' => 'Choose a future pickup after the approval/payment window and a return within 365 days.']);
        }

        return [$start, $end];
    }

    public static function parse(string $value): Carbon
    {
        return Carbon::parse(strlen($value) === 10 ? $value.'T10:00' : $value, 'Asia/Amman')->utc();
    }

    public static function local(Carbon $value): string
    {
        return $value->copy()->timezone('Asia/Amman')->format('Y-m-d\TH:i');
    }
}
