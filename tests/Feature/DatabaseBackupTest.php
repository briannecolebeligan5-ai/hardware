<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

test('sqlite databases can be backed up and restored from a verified backup', function () {
    $connectionName = 'backup_test';
    $databasePath = storage_path('framework/testing/database-backup-test.sqlite');
    $previousDefault = DB::getDefaultConnection();
    $existingBackups = Storage::disk('local')->files('backups');

    File::ensureDirectoryExists(dirname($databasePath));
    File::delete($databasePath);
    File::put($databasePath, '');
    Config::set('database.connections.'.$connectionName, array_merge(
        config('database.connections.sqlite'),
        ['database' => $databasePath],
    ));
    Config::set('database.default', $connectionName);
    DB::purge($connectionName);

    try {
        DB::connection()->statement('CREATE TABLE backup_test_data (value TEXT NOT NULL)');
        DB::connection()->table('backup_test_data')->insert(['value' => 'original']);

        $this->artisan('app:backup-database')->assertExitCode(0);

        $newBackups = array_values(array_diff(
            Storage::disk('local')->files('backups'),
            $existingBackups,
        ));
        expect($newBackups)->toHaveCount(1);
        $backupFilename = basename($newBackups[0]);

        DB::connection()->table('backup_test_data')->update(['value' => 'changed']);

        $this->artisan('app:restore-database', [
            'backup' => $backupFilename,
            '--force' => true,
        ])->assertExitCode(0);

        expect(DB::connection()->table('backup_test_data')->value('value'))
            ->toBe('original');
    } finally {
        DB::purge($connectionName);
        Config::set('database.default', $previousDefault);
        File::delete($databasePath);
        File::delete($databasePath.'-wal');
        File::delete($databasePath.'-shm');
        foreach (array_diff(Storage::disk('local')->files('backups'), $existingBackups) as $backup) {
            Storage::disk('local')->delete($backup);
        }
    }
});
