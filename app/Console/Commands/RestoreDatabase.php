<?php

namespace App\Console\Commands;

use App\Support\SqliteBackupManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('app:restore-database {backup : Backup filename from the private backups directory} {--force : Skip the confirmation prompt}')]
#[Description('Restore the SQLite database from a verified backup')]
class RestoreDatabase extends Command
{
    public function handle(SqliteBackupManager $backups): int
    {
        $filename = (string) $this->argument('backup');

        if (! $this->option('force') && ! $this->confirm("Restore {$filename}? The current database will be backed up first.")) {
            $this->info('Database restore cancelled.');

            return self::SUCCESS;
        }

        try {
            $rollbackPath = $backups->restore($filename);
        } catch (Throwable $exception) {
            $this->error('Database restore failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Database restored from '.$filename.'. The previous database is preserved at '.$rollbackPath.'.');

        return self::SUCCESS;
    }
}
