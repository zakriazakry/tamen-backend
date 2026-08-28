<?php

use App\Jobs\CleanupExpiredTokensJob;
use App\Jobs\ExpiringPoliciesReminderJob;
use Illuminate\Support\Facades\Schedule;

// Reconcile pending payments (mock provider auto-completes them)
Schedule::call(function () {
    \Illuminate\Support\Facades\DB::table('payments')
        ->where('status', 'pending')
        ->where('created_at', '<', now()->subMinutes(5))
        ->update(['status' => 'paid', 'paid_at' => now()]);
})->everyFifteenMinutes();

// Daily 01:00 — refresh operational status (per architecture doc)
Schedule::job(new \App\Jobs\RecalculatePolicyStatusJob())->dailyAt('01:00');

// Daily 08:00 — expiry reminders
Schedule::job(new ExpiringPoliciesReminderJob())->dailyAt('08:00');

// Daily 02:00 — clean temporary uploads & expired tokens
Schedule::job(new CleanupExpiredTokensJob())->dailyAt('02:00');