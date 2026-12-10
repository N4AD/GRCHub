<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ResetDemo extends Command
{
    protected $signature = 'grc:reset-demo {--force : Confirm deletion without an interactive prompt}';

    protected $description = 'Delete local demo data and recreate the original demo accounts and reports';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing']) || ! config('grc.demo')) {
            $this->error('Reset is only available in a local demo environment (APP_ENV=local and GRC_DEMO=true).');

            return self::FAILURE;
        }

        $this->warn('This deletes all reports, comments, attachments, accounts, and acknowledgments in this demo database.');
        if (! $this->option('force') && ! $this->confirm('Reset this local demo to its original sample data?', false)) {
            $this->info('Reset cancelled. Your data is unchanged.');

            return self::SUCCESS;
        }

        Storage::disk('local')->deleteDirectory('report-attachments');
        $result = $this->call('migrate:fresh', ['--force' => true, '--seed' => true]);
        if ($result !== self::SUCCESS) {
            return $result;
        }

        $this->call('cache:clear');
        $this->info('Demo restored. Sign out and sign in again using a demo account.');

        return self::SUCCESS;
    }
}
