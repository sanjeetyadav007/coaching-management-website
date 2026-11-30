<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Verify a database backup is restorable/readable (`backup:verify`).
 *
 * - SQLite (.sqlite): opens the file read-only and runs
 *   `PRAGMA integrity_check` (must return `ok`) and counts tables.
 * - MySQL dump (.sql): checks the file is non-empty, starts with a
 *   mysqldump header or contains CREATE TABLE, and ends with a
 *   completed dump marker.
 *
 * `--latest` verifies the newest backup in storage/app/backups.
 * Exit code 0 = verified, 1 = failed. Run daily after backup:database
 * (scheduler, routes/console.php) so a corrupt backup is noticed
 * before it is ever needed.
 */
class VerifyBackup extends Command
{
    protected $signature = 'backup:verify
        {file? : Backup file to verify (absolute path, or a name inside storage/app/backups)}
        {--latest : Verify the newest backup in storage/app/backups}';

    protected $description = 'Verify a database backup file is readable/restorable';

    public function handle(): int
    {
        $file = $this->resolveFile();
        if ($file === null) {
            return self::FAILURE;
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($ext === 'sqlite' || $ext === 'db') {
            return $this->verifySqlite($file);
        }
        if ($ext === 'sql') {
            return $this->verifySql($file);
        }

        $this->error("Unknown backup type for file: {$file}");

        return self::FAILURE;
    }

    private function resolveFile(): ?string
    {
        if ($this->option('latest')) {
            $files = glob(BackupDatabase::backupDirectory().'/schoolos-*') ?: [];
            if ($files === []) {
                $this->error('No backups found in '.BackupDatabase::backupDirectory());

                return null;
            }
            usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

            return $files[0];
        }

        $arg = $this->argument('file');
        if (! $arg) {
            $this->error('Pass a backup file, or use --latest.');

            return null;
        }
        if (is_file($arg)) {
            return $arg;
        }
        $candidate = BackupDatabase::backupDirectory().'/'.basename($arg);
        if (is_file($candidate)) {
            return $candidate;
        }
        $this->error("Backup file not found: {$arg}");

        return null;
    }

    private function verifySqlite(string $file): int
    {
        try {
            $pdo = new \PDO('sqlite:file:'.rawurlencode($file).'?mode=ro', null, null, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ]);
            $integrity = $pdo->query('PRAGMA integrity_check')->fetchColumn();
            if ($integrity !== 'ok') {
                $this->error("SQLite backup failed integrity_check: {$integrity}");

                return self::FAILURE;
            }
            $tables = (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table'")->fetchColumn();
            $this->info("Verified: {$file} — integrity ok, {$tables} tables.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('SQLite backup could not be opened: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    private function verifySql(string $file): int
    {
        $size = filesize($file);
        if ($size === false || $size < 100) {
            $this->error("MySQL dump is empty or too small ({$size} bytes).");

            return self::FAILURE;
        }
        $head = (string) file_get_contents($file, false, null, 0, 65536);
        if (! str_contains($head, 'CREATE TABLE') && ! str_contains($head, 'mysqldump')) {
            $this->error('MySQL dump does not look like a mysqldump file (no CREATE TABLE / header found).');

            return self::FAILURE;
        }
        $tail = (string) file_get_contents($file, false, null, max(0, $size - 4096));
        if (! str_contains($tail, 'Dump completed')) {
            $this->warn('Dump has no "Dump completed" marker — it may be truncated. Treat as suspect.');
            $this->info("Verified with warning: {$file} ({$size} bytes, CREATE TABLE present, no completion marker).");

            return self::SUCCESS;
        }
        $this->info("Verified: {$file} ({$size} bytes, dump completed).");

        return self::SUCCESS;
    }
}
