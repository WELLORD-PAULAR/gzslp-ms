<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DatabaseBackup extends Command
{
    protected $signature = 'db:backup-sqlite';
    protected $description = 'Create a safe daily snapshot of the SQLite database';

    public function handle()
    {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $filename = 'backup-' . now()->format('Y-m-d_H-i-s') . '.sqlite';
        $destination = str_replace('\\', '/', $backupDir . '/' . $filename);

        DB::connection('sqlite')->statement("VACUUM INTO '{$destination}'");

        $this->info("SQLite backup created: {$filename}");

        // Clean up backups older than 14 days
        foreach (File::files($backupDir) as $file) {
            if ($file->getMTime() < now()->subDays(14)->getTimestamp()) {
                File::delete($file->getPathname());
            }
        }
    }
}
