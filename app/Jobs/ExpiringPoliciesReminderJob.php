<?php

namespace App\Jobs;

use App\Services\NotificationService;
use App\Models\Policy;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExpiringPoliciesReminderJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $notify = app(NotificationService::class);

        Policy::query()
            ->where('status', 'active')
            ->whereBetween('expires_at', [now(), now()->addDays(30)])
            ->with('owner')
            ->each(function (Policy $policy) use ($notify) {
                $days = (int) now()->diffInDays($policy->expires_at, false);
                $notify->notify(
                    $policy->owner,
                    'policy_expiring_soon',
                    'وثيقتك على وشك الانتهاء',
                    "تبقى {$days} يوم على انتهاء وثيقة التأمين {$policy->policy_number}.",
                    'policy',
                    $policy->id
                );
            });
    }
}