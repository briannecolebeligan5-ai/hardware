<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use Throwable;

class SqliteBackupManager
{
    public function create(): string
    {
        $connection = $this->sqliteConnection();
        $databasePath = $this->databasePath($connection);

        if (! File::exists($databasePath)) {
            throw new RuntimeException('The configured SQLite database file does not exist.');
        }

        $directory = Storage::disk('local')->path('backups');
        File::ensureDirectoryExists($directory);

        $filename = 'database-'.now()->format('Ymd-His-u').'.sqlite';
        $backupPath = $directory.DIRECTORY_SEPARATOR.$filename;

        if (File::exists($backupPath)) {
            throw new RuntimeException("A backup already exists for {$filename}.");
        }

        $pdo = $connection->getPdo();
        $quotedPath = $pdo->quote($backupPath);

        if ($quotedPath === false) {
            throw new RuntimeException('Unable to prepare the backup file path.');
        }

        try {
            $pdo->exec("VACUUM INTO {$quotedPath}");
            $this->verify($backupPath);
        } catch (Throwable $exception) {
            File::delete($backupPath);
            throw $exception;
        }

        return $backupPath;
    }

    public function restore(string $filename): string
    {
        if (! preg_match('/\Adatabase-\d{8}-\d{6}-\d{6}\.sqlite\z/', $filename)) {
            throw new RuntimeException('Use a backup filename from the private backups directory.');
        }

        $sourcePath = Storage::disk('local')->path('backups'.DIRECTORY_SEPARATOR.$filename);

        if (! File::exists($sourcePath)) {
            throw new RuntimeException('The requested backup file was not found.');
        }

        $this->verify($sourcePath);

        $connectionName = DB::getDefaultConnection();
        $connection = $this->sqliteConnection();

        if ($connection->transactionLevel() > 0) {
            throw new RuntimeException('Cannot restore the database while a transaction is active.');
        }

        $databasePath = $this->databasePath($connection);
        $rollbackPath = $this->create();
        $temporaryPath = $databasePath.'.restore-'.str()->uuid().'.tmp';

        try {
            if (! File::copy($sourcePath, $temporaryPath)) {
                throw new RuntimeException('Unable to stage the requested backup.');
            }

            $this->verify($temporaryPath);
            $pdo = $connection->getPdo();
            $journalStatement = $pdo->query('PRAGMA journal_mode');

            if ($journalStatement === false) {
                throw new RuntimeException('Unable to inspect the SQLite journal mode before restoring.');
            }

            if ($journalStatement->fetchColumn() === 'wal') {
                $pdo->query('PRAGMA wal_checkpoint(FULL)');
            }

            DB::purge($connectionName);
            foreach ([$databasePath.'-wal', $databasePath.'-shm'] as $sidecarPath) {
                if (File::exists($sidecarPath) && ! File::delete($sidecarPath)) {
                    throw new RuntimeException('Unable to remove a SQLite journal sidecar before restoring.');
                }
            }

            if (! File::copy($temporaryPath, $databasePath)) {
                if (! File::copy($rollbackPath, $databasePath)) {
                    throw new RuntimeException('Unable to replace the database; the previous database is preserved in the backup directory.');
                }

                throw new RuntimeException('Unable to replace the database with the selected backup.');
            }

            return $rollbackPath;
        } finally {
            File::delete($temporaryPath);
        }
    }

    /** @return list<string> */
    public function prune(): array
    {
        $directory = Storage::disk('local')->path('backups');
        $cutoff = now()->subDays(30)->getTimestamp();
        $failedDeletes = [];

        foreach (File::files($directory) as $file) {
            if (! preg_match('/\Adatabase-\d{8}-\d{6}-\d{6}\.sqlite\z/', $file->getFilename())) {
                continue;
            }

            if ($file->getMTime() < $cutoff && ! File::delete($file->getPathname())) {
                $failedDeletes[] = $file->getFilename();
            }
        }

        return $failedDeletes;
    }

    private function sqliteConnection(): Connection
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Database backup and restore currently support SQLite only.');
        }

        $databasePath = $connection->getDatabaseName();

        if ($databasePath === ':memory:' || str_starts_with($databasePath, 'file:')) {
            throw new RuntimeException('Database backup and restore require a file-backed SQLite database.');
        }

        return $connection;
    }

    private function databasePath(Connection $connection): string
    {
        $path = $connection->getDatabaseName();

        if ($path === '') {
            throw new RuntimeException('The configured SQLite database path is empty.');
        }

        return $path;
    }

    private function verify(string $path): void
    {
        try {
            $pdo = new PDO('sqlite:'.$path, options: [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $statement = $pdo->query('PRAGMA integrity_check');

            if ($statement === false) {
                throw new RuntimeException('The SQLite integrity check could not be run.');
            }

            $result = $statement->fetchColumn();
        } catch (Throwable $exception) {
            throw new RuntimeException('The SQLite backup could not be verified.', previous: $exception);
        }

        if ($result !== 'ok') {
            throw new RuntimeException('The SQLite backup failed its integrity check.');
        }
    }
}
