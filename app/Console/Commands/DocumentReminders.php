<?php

namespace App\Console\Commands;

use App\Models\CarDocument;
use App\Models\CompanyDocument;
use App\Notifications\WorkflowNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class DocumentReminders extends Command
{
    protected $signature = 'documents:remind';

    protected $description = 'Log deduplicated 30, 7 and 1 day document expiration reminders';

    public function handle(): int
    {
        foreach ([CompanyDocument::class, CarDocument::class] as $class) {
            foreach ([30, 7, 1] as $days) {
                $class::whereNull('superseded_at')->where('status', 'verified')->whereDate('expires_at', today()->addDays($days))->chunkById(100, function ($documents) use ($days) {
                    foreach ($documents as $doc) {
                        $key = 'document-reminder:'.$doc->getMorphClass().':'.$doc->id.':'.$doc->expires_at->toDateString().':'.$days;
                        Cache::lock($key.':lock', 60)->get(function () use ($key, $doc, $days) {
                            if (Cache::has($key)) {
                                return;
                            }$user = $doc instanceof CompanyDocument ? $doc->company->owner : $doc->car->company->owner;
                            $user?->notify(new WorkflowNotification('document.expires_in_'.$days.'_days', $doc->getMorphClass().' #'.$doc->id));
                            Cache::put($key, true, now()->addDays(40));
                        });
                    }
                });
            }
        }

        return self::SUCCESS;
    }
}
