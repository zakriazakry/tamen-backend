<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SerialGenerator
{
    /** Charset without confusing I/O/0/1 for human-readable codes. */
    private const CHARSET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function policySerial(string $prefix = 'LIC'): string
    {
        $year = now()->year;
        $pick = fn () => Str::upper(collect(range(0, 3))
            ->map(fn () => self::CHARSET[random_int(0, strlen(self::CHARSET) - 1)])
            ->implode(''));

        return "{$prefix}-{$year}-{$pick()}-{$pick()}";
    }

    public static function policyNumber(string $prefix = 'POL'): string
    {
        return sprintf('%s-%d-%06d', $prefix, now()->year, self::nextId('policy_number', $prefix));
    }

    public static function invoiceNumber(string $prefix = 'INV'): string
    {
        return sprintf('%s-%d-%06d', $prefix, now()->year, self::nextId('invoice_number', $prefix));
    }

    public static function requestNumber(string $prefix = 'REQ'): string
    {
        return sprintf('%s-%d-%06d', $prefix, now()->year, self::nextId('request_number', $prefix));
    }

    public static function claimNumber(string $prefix = 'CLM'): string
    {
        return sprintf('%s-%d-%06d', $prefix, now()->year, self::nextId('claim_number', $prefix));
    }

    /** Human-readable, collision-resistant identifier for a card batch. */
    public static function rechargeBatchNumber(string $prefix = 'RCB'): string
    {
        return sprintf('%s-%s-%s', $prefix, now()->format('Ymd'), Str::upper(Str::random(6)));
    }

    public static function uuid(): string
    {
        return (string) Str::uuid();
    }

    private static function nextId(string $column, string $prefix): int
    {
        $table = match ($column) {
            'policy_number' => 'policies',
            'invoice_number' => 'invoices',
            'request_number' => 'insurance_requests',
            'claim_number' => 'claims',
        };

        $prefixSql = '%'.(string) $prefix.'-'.now()->year.'-%';

        return (int) DB::table($table)
            ->where($column, 'like', $prefixSql)
            ->count() + 1;
    }
}
