<?php

namespace App\Console\Commands;

use App\Models\Policy;
use App\Services\PolicyDocumentService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Renders the PDF document for policies that do not have one yet.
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
        $query = Policy::query()->with(['company', 'product', 'plan', 'vehicle', 'owner', 'invoice']);

        if ($id = $this->option('policy')) {
            $query->whereKey($id);
        } elseif (! $this->option('force')) {
            $query->whereNull('pdf_path');
        }

        $policies = $query->orderBy('id')->get();

        if ($policies->isEmpty()) {
            $this->info('لا توجد وثائق بحاجة إلى توليد.');

            return self::SUCCESS;
        }

        $this->withProgressBar($policies, function (Policy $policy) use ($documents) {
            try {
                $path = $documents->ensure($policy, force: (bool) $this->option('force'));
                $this->newLine();
                $this->line("  ✔ {$policy->policy_number} → {$path}");
            } catch (Throwable $e) {
                $this->newLine();
                $this->error("  ✖ {$policy->policy_number}: {$e->getMessage()}");
            }
        });

        $this->newLine(2);
        $this->info('تمت المعالجة: '.$policies->count().' وثيقة.');

        return self::SUCCESS;
    }
}
