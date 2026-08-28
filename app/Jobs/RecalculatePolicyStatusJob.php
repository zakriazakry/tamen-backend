<?php

namespace App\Jobs;

use App\Models\Policy;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Refreshes stored operational status of policies. The computed status is
 * always derived at runtime; this job keeps the persisted column tidy for
 * revoked/cancelled/pending only (per architecture doc §2.9).
 */
class RecalculatePolicyStatusJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Policy::query()
            ->whereIn('status', ['active', 'pending'])
            ->each(function (Policy $policy) {
                if ($policy->status === 'pending' && $policy->issued_at) {
                    $policy->update(['status' => 'active']);
                }
            });
    }
}