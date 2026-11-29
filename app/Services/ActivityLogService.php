<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Company;
use App\Models\Payment;
use App\Notifications\WorkflowNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ActivityLogService
{
    public function record(string $action, Model $subject, ?int $actor = null): void
    {
        $log = new ActivityLog;
        $log->forceFill(['user_id' => $actor, 'action' => $action, 'description' => $action]);
        $log->subject()->associate($subject);
        $log->save();
        if ($subject instanceof Booking || $subject instanceof Company || $subject instanceof Car || $subject instanceof Payment) {
            $recipients = match (true) {
                $subject instanceof Booking => [$subject->customer, $subject->car->company->owner],
                $subject instanceof Company => [$subject->owner],
                $subject instanceof Car => [$subject->company->owner],
                default => [$subject->booking->customer],
            };
            $reference = $subject->getMorphClass().' #'.$subject->id;
            DB::afterCommit(function () use ($recipients, $action, $reference) {
                foreach ($recipients as $user) {
                    if ($user) {
                        $user->notify(new WorkflowNotification($action, $reference));
                    }
                }
            });
        }
    }
}
