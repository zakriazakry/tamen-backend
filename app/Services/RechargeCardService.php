<?php

namespace App\Services;

use App\Exceptions\WalletException;
use App\Models\AdminUser;
use App\Models\RechargeCard;
use App\Models\RechargeCardBatch;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Issues and exports recharge-card batches.
 *
 * Security model:
 *  - codes are random (CSPRNG), 10 digits, unique, never sequential;
 *  - only a keyed hash is persisted; the plaintext is written once to an
 *    encrypted archive (Laravel Crypt) used solely for exports;
 *  - the archive lives on the private disk and is only ever read back through
 *    permission-checked, audited endpoints.
 */
class RechargeCardService
{
    private const ARCHIVE_DIR = 'wallet/batches';

    /**
     * Create a batch of `quantity` cards worth `amount` each.
     *
     * @return array{batch: RechargeCardBatch, codes: array<int, string>}
     */
    public function createBatch(AdminUser $admin, string $amount, int $quantity): array
    {
        $amount = Money::normalize($amount);

        if (! Money::isPositive($amount)) {
            throw WalletException::invalidAmount();
        }

        $max = $this->maxBatchQuantity();
        if ($quantity < 1 || $quantity > $max) {
            throw WalletException::invalidQuantity($max);
        }

        return DB::transaction(function () use ($admin, $amount, $quantity) {
            $batch = RechargeCardBatch::query()->create([
                'batch_number' => SerialGenerator::rechargeBatchNumber(),
                'amount' => $amount,
                'quantity' => $quantity,
                'created_by' => $admin->id,
            ]);

            $now = now();
            $codes = [];
            $hashes = [];
            $rows = [];

            while (count($codes) < $quantity) {
                $code = $this->randomCode();
                $hash = RechargeCard::hash($code);

                if (isset($hashes[$hash]) || RechargeCard::query()->where('code_hash', $hash)->exists()) {
                    continue;
                }

                $hashes[$hash] = true;
                $codes[] = $code;
                $rows[] = [
                    'batch_id' => $batch->id,
                    'code_hash' => $hash,
                    'amount' => $amount,
                    'status' => RechargeCard::STATUS_UNUSED,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            RechargeCard::query()->insert($rows);

            $path = self::ARCHIVE_DIR.'/'.$batch->batch_number.'.txt.enc';
            Storage::disk('local')->put($path, Crypt::encryptString(implode("\n", $codes)."\n"));
            $batch->update(['codes_file_path' => $path]);

            return ['batch' => $batch->fresh(), 'codes' => $codes];
        });
    }

    /** A single CSPRNG 10-digit code, zero-padded so it may start with 0. */
    public function randomCode(): string
    {
        $length = (int) config('wallet.card_code_length', 10);
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }

    /**
     * Decrypt the archived plaintext codes for a batch (export only).
     *
     * @return array<int, string>
     */
    public function codesFor(RechargeCardBatch $batch): array
    {
        $path = $batch->codes_file_path;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            return [];
        }

        try {
            $plain = Crypt::decryptString(Storage::disk('local')->get($path));
        } catch (\Throwable) {
            return [];
        }

        return array_values(array_filter(
            preg_split('/\r?\n/', $plain) ?: [],
            fn (string $line) => $line !== ''
        ));
    }

    /** `50.000` → `50`, `12.500` → `12.5` */
    public function amountLabel(string $amount): string
    {
        return rtrim(rtrim(Money::normalize($amount), '0'), '.');
    }

    public function txtFileName(RechargeCardBatch $batch): string
    {
        $base = $this->amountLabel((string) $batch->amount).'LYD-'.$batch->created_at->format('Ymd');

        // Same amount + same day → disambiguate with the batch number.
        $duplicates = RechargeCardBatch::query()
            ->where('amount', $batch->amount)
            ->whereDate('created_at', $batch->created_at->toDateString())
            ->whereKeyNot($batch->getKey())
            ->exists();

        return $duplicates ? $base.'-'.$batch->batch_number.'.txt' : $base.'.txt';
    }

    private function maxBatchQuantity(): int
    {
        $value = Setting::get('wallet_max_batch_quantity', config('wallet.max_batch_quantity'));

        return max(1, (int) $value);
    }
}
