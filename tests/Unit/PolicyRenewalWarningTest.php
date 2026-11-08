<?php

namespace Tests\Unit;

use App\Models\Policy;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PolicyRenewalWarningTest extends TestCase
{
    public function test_warning_is_limited_to_the_final_fifteen_days(): void
    {
        $now = Carbon::parse('2026-11-08 12:00:00');
        foreach ([365 => 'active', 30 => 'active', 16 => 'active', 15 => 'expiring_soon', 14 => 'expiring_soon', 1 => 'expiring_soon', 0 => 'expired', -1 => 'expired'] as $days => $expected) {
            $policy = new Policy(['status' => 'active', 'expires_at' => $now->copy()->addDays($days)]);
            $this->assertSame($expected, $policy->computedStatus($now->toIso8601String()), "Remaining days: $days");
        }
    }

    public function test_revocation_stays_terminal_and_old_warning_flags_do_not_override_dates(): void
    {
        $now = Carbon::parse('2026-11-08 12:00:00');
        foreach (['revoked', 'cancelled'] as $status) {
            $policy = new Policy(['status' => $status, 'expires_at' => $now->copy()->addDays(10)]);
            $this->assertSame($status, $policy->computedStatus($now->toIso8601String()));
        }
        $policy = new Policy(['status' => 'expiring_soon', 'expires_at' => $now->copy()->addDays(365)]);
        $this->assertSame('active', $policy->computedStatus($now->toIso8601String()));
    }
}
