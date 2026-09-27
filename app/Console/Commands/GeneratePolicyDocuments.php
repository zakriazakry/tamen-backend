<?php

namespace App\Console\Commands;

use App\Models\Policy;
use App\Services\PolicyDocumentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Renders the PDF document for insurance policies.
 *
 * A policy is considered "missing" when it has no recorded path OR the file it
 * points at no longer exists on the disk, so a wiped or restored storage
 * directory is healed by simply re-running this command.
 *
 * Usage:
 *   php artisan policies:documents             # only missing documents
 *   php artisan policies:documents --force     # rebuild every document
 *   php artisan policies:documents --policy=12 # a single policy
 */
class GeneratePolicyDocuments extends Command
{
    protected $signature = 'policies:documents
                            {--force : Rebuild documents that already exist}
                            {--policy= : Only process this policy id}';

    protected $description = 'Generate the PDF document for issued insurance policies';

    public function handle(PolicyDocumentService $documents): int
    {
        $force = (bool) $this->option('force');
        $onlyId = $this->option('policy');

        $total = Policy::query()->count();

        $query = Policy::query()->with(['company', 'product', 'plan', 'vehicle', 'owner', 'invoice']);

        if ($onlyId) {
            $query->whereKey($onlyId);
        }

        $candidates = $query->orderBy('id')->get();

        // Skip anything whose file is already on disk, unless asked to rebuild.
        if (! $force) {
            $candidates = $candidates
                ->reject(fn (Policy $policy) => $this->documentExists($policy))
                ->values();
        }

        $this->line("  إجمالي الوثائق: {$total}");

        if ($candidates->isEmpty()) {
            $this->info('كل الوثائق لديها ملف PDF موجود بالفعل. استخدم --force لإعادة التوليد.');

            return self::SUCCESS;
        }

        $this->line("  بحاجة إلى توليد: {$candidates->count()}");
        $this->newLine();

        $generated = 0;
        $failed = 0;

        foreach ($candidates as $policy) {
            try {
                $path = $documents->ensure($policy, force: $force);
                $generated++;
                $this->line("  ✔ {$policy->policy_number} → {$path}");
            } catch (Throwable $e) {
                $failed++;
                $this->error("  ✖ {$policy->policy_number}: {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("تم التوليد: {$generated}".($failed ? "  |  فشل: {$failed}" : ''));

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function documentExists(Policy $policy): bool
    {
        return $policy->pdf_path
            && Storage::disk(PolicyDocumentService::DISK)->exists($policy->pdf_path);
    }
}
