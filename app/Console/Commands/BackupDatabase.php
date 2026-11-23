<?php

namespace App\Console\Commands;

use App\Support\SqliteBackupManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('app:backup-database')]
#[Description('Create a verified SQLite backup and remove backups older than 30 days')]
class BackupDatabase extends Command
{
    public function handle(SqliteBackupManager $backups): int
    {
        try {
            $backupPath = $backups->create();
        } catch (Throwable $exception) {
            $this->error('Database backup failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Database backup created and verified: '.$backupPath);

        $failedDeletes = $backups->prune();

        if ($failedDeletes !== []) {
            $this->warn('Could not remove expired backups: '.implode(', ', $failedDeletes));
        }

        return self::SUCCESS;
    }
}
