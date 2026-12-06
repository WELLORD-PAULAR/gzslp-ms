<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BackupTransactions extends Command
{
    protected $signature = 'db:backup-transactions';
    protected $description = 'Backup transactions';

    public function handle()
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        
        $data = [
            'orders' => DB::table('orders')->get(),
            'order_items' => DB::table('order_items')->get()
        ];

        $filename = "backups/transactions_{$timestamp}.json";
        
        // Save to storage/app/backups/ (or any configured disk like S3)
        Storage::disk('local')->put($filename, json_encode($data, JSON_PRETTY_PRINT));

        // Delete backups older than 14 days
        $this->cleanOldBackups();
        $this->info("Backup saved to {$filename}");
    }

    protected function cleanOldBackups()
    {
        $files = Storage::disk('local')->files('backups');
        foreach ($files as $file) {
            if (Storage::disk('local')->lastModified($file) < now()->subDays(14)->timestamp) {
                Storage::disk('local')->delete($file);
            }
        }
    }
}
