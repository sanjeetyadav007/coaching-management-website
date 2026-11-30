<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/**
 * Scheduled database backup (`backup:database`, daily 02:00 via the
 * scheduler in routes/console.php).
 *
 * - SQLite (local dev / tests): copies the database file, then verifies
 *   the copy with `PRAGMA integrity_check` before reporting success.
 * - MySQL / TiDB (production): runs `mysqldump --single-transaction`
 *   with credentials taken from the DB config (never from argv, never
 *   logged); the dump is checked for a CREATE TABLE before it counts.
 * - Retention: backups older than BACKUP_RETENTION_DAYS (default 30)
 *   are pruned after a successful run.
 *
 * Backups land in storage/app/backups/ and are never committed.
 * See docs/BACKUP_RECOVERY.md for restore procedures.
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:database
        {--path= : Directory to store the backup in (default: storage/app/backups)}
        {--retention-days= : Keep backups newer than this many days (default: BACKUP_RETENTION_DAYS or 30)}
        {--no-prune : Skip retention pruning}';

    protected $description = 'Back up the application database (SQLite copy or mysqldump) with retention pruning';

    public function handle(): int
    {
        $dir = $this->option('path') ?: storage_path('app/backups');
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            $this->error("Cannot create backup directory: {$dir}");

            return self::FAILURE;
        }

        $started = microtime(true);
        $connection = config('database.default');
        $stamp = now()->format('Ymd-His');

        if ($connection === 'sqlite') {
            $file = $this->backupSqlite($dir, $stamp);
        } elseif (in_array($connection, ['mysql', 'mariadb'], true)) {
            $file = $this->backupMysql($dir, $stamp);
        } else {
            $this->error("Backup is not implemented for the '{$connection}' connection.");

            return self::FAILURE;
        }

        if ($file === null) {
            return self::FAILURE;
        }

        $seconds = round(microtime(true) - $started, 2);
        $this->info("Backup written: {$file} (".number_format(filesize($file))." bytes, {$seconds}s)");

        if (! $this->option('no-prune')) {
            $retention = (int) ($this->option('retention-days') ?: env('BACKUP_RETENTION_DAYS', 30));
            $pruned = $this->prune($dir, $retention, basename($file));
            $this->info("Retention: kept backups newer than {$retention} day(s); pruned {$pruned} old file(s).");
        }

        return self::SUCCESS;
    }

    private function backupSqlite(string $dir, string $stamp): ?string
    {
        $source = (string) config('database.connections.sqlite.database');
        if ($source === ':memory:' || $source === '' || ! is_file($source)) {
            $this->error('SQLite database file not found (in-memory databases cannot be backed up).');

            return null;
        }
        $file = $dir.'/schoolos-'.$stamp.'.sqlite';
        // Copy under a read lock so a concurrent write cannot tear the file.
        $handle = fopen($source, 'rb');
        if ($handle === false || ! flock($handle, LOCK_SH)) {
            $this->error('Could not lock the SQLite database for backup.');

            return null;
        }
        $copied = copy($source, $file);
        flock($handle, LOCK_UN);
        fclose($handle);
        if (! $copied) {
            $this->error('Failed to copy the SQLite database file.');

            return null;
        }
        // Verify the copy before reporting success.
        try {
            $pdo = new \PDO('sqlite:'.$file, null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            $result = $pdo->query('PRAGMA integrity_check')->fetchColumn();
            if ($result !== 'ok') {
                $this->error('Backup copy failed integrity_check: '.$result);
                @unlink($file);

                return null;
            }
        } catch (\Throwable $e) {
            $this->error('Backup copy could not be opened for verification: '.$e->getMessage());
            @unlink($file);

            return null;
        }

        return $file;
    }

    private function backupMysql(string $dir, string $stamp): ?string
    {
        $binary = trim((string) shell_exec('command -v mysqldump'));
        if ($binary === '') {
            $this->error('mysqldump was not found on PATH. Install the MySQL client (production image) or back up from the TiDB Cloud console.');

            return null;
        }
        $cfg = config('database.connections.mysql');
        $file = $dir.'/schoolos-'.$stamp.'.sql';
        $process = new Process([
            $binary,
            '--single-transaction', '--routines', '--triggers', '--events',
            '--host='.$cfg['host'], '--port='.(string) ($cfg['port'] ?? 3306),
            '--user='.$cfg['username'], $cfg['database'],
        ]);
        // Password via environment, never on the command line / in logs.
        $process->setEnv(array_merge($_SERVER, ['MYSQL_PWD' => (string) $cfg['password']]));
        $process->setTimeout(1800);
        $process->run();
        if (! $process->isSuccessful()) {
            $this->error('mysqldump failed: '.trim($process->getErrorOutput()));
            @unlink($file);

            return null;
        }
        file_put_contents($file, $process->getOutput());
        if (! is_file($file) || filesize($file) < 100 || ! str_contains((string) file_get_contents($file, false, null, 0, 65536), 'CREATE TABLE')) {
            $this->error('mysqldump produced an empty or invalid dump.');
            @unlink($file);

            return null;
        }

        return $file;
    }

    /** Delete backup files older than $retentionDays (never the file just made). */
    private function prune(string $dir, int $retentionDays, string $keepFile): int
    {
        $cutoff = time() - $retentionDays * 86400;
        $pruned = 0;
        foreach (glob($dir.'/schoolos-*') ?: [] as $path) {
            if (basename($path) === $keepFile || ! is_file($path)) {
                continue;
            }
            if (filemtime($path) < $cutoff && @unlink($path)) {
                $pruned++;
            }
        }

        return $pruned;
    }

    /** Directory used by backup:verify --latest. */
    public static function backupDirectory(): string
    {
        return storage_path('app/backups');
    }
}
