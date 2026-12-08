# Database backups and recovery

The application creates a verified SQLite backup every day at 2:00 a.m. Backups are stored outside the public web root in `storage/app/private/backups`, and automatic cleanup removes backups older than 30 days.

Run a backup manually:

```sh
php artisan app:backup-database
```

Restore a backup by filename. The command verifies the selected backup, saves a copy of the current database first, and asks for confirmation unless `--force` is provided:

```sh
php artisan app:restore-database database-YYYYMMDD-HHMMSS-ffffff.sqlite
```

Laravel's scheduler must be running for daily backups. Configure the host's task scheduler to run `php artisan schedule:run` every minute, or use `php artisan schedule:work` for a continuously running development process.

These commands currently support file-backed SQLite databases only. Keep an additional copy of the private backups directory on separate storage for protection against disk loss.
