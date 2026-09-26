<?php

namespace App\Console\Commands;

use App\Models\AdminUser;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class AdminPasswordCommand extends Command
{
    protected $signature = 'tamen:admin-password {email} {--password=}';

    protected $description = 'Reset an admin panel account password (generates a strong one when not provided)';

    public function handle(): int
    {
        $admin = AdminUser::query()->where('email', $this->argument('email'))->first();

        if (! $admin) {
            $this->error("No admin account found for {$this->argument('email')}");

            return self::FAILURE;
        }

        $password = $this->option('password') ?: Str::password(12, symbols: false);

        $admin->update(['password' => $password, 'is_active' => true]);

        $this->info('Password updated successfully.');
        $this->line("  Email:    {$admin->email}");
        $this->line("  Password: {$password}");

        return self::SUCCESS;
    }
}
