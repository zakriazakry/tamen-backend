<?php

namespace App\Jobs;

use App\Models\Policy;
use App\Services\NotificationService;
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
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays(Policy::RENEWAL_WARNING_DAYS))
            ->with('owner')
            ->each(function (Policy $policy) use ($notify) {
                $days = (int) ceil(now()->diffInDays($policy->expires_at, false));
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
