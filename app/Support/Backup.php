<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Database backup & restore (Phase 3).
 *
 * - MySQL: mysqldump when available, otherwise a pure-PHP dumper.
 * - SQLite: pure-PHP dumper (works even on :memory: databases).
 * - Restore: the `mysql` / `sqlite3` CLI when available; otherwise the
 *   statements from a dump produced by this class are executed one by
 *   one (our own dumps contain only DROP/CREATE/INSERT statements, so
 *   splitting on ";\n" is safe for them).
 *
 * Backups live in storage/app/private/backups/ — never public.
 * Only the file name (basename) is ever accepted from the outside,
 * so a restore/download can never escape that directory.
 */
class Backup
{
    public static function directory(): string
    {
        $dir = storage_path('app/private/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    public static function fileName(): string
    {
        return 'madrasakhoj-'.now()->format('Y-m-d-His').'.sql';
    }

    /**
     * Resolve the mysqldump binary: MYSQLDUMP_PATH env (via config),
     * then PATH, then common install locations (incl. Windows
     * XAMPP / WAMP / Laragon, where the binaries exist but are
     * usually NOT on PATH). Null when nothing is found — the
     * caller then uses the pure-PHP dumper instead.
     */
    public static function mysqldumpPath(): ?string
    {
        return self::resolveBinary('mysqldump', self::configuredBinaryPath('dump_path'));
    }

    /** Same resolution for the `mysql` client (used for restores). */
    public static function mysqlPath(): ?string
    {
        return self::resolveBinary('mysql', self::configuredBinaryPath('mysql_path'));
    }

    /** Env override from the mysql or mariadb connection config. */
    private static function configuredBinaryPath(string $key): mixed
    {
        return config('database.connections.mysql.'.$key)
            ?? config('database.connections.mariadb.'.$key);
    }

    private static function resolveBinary(string $name, mixed $override): ?string
    {
        // 1. Explicit path from the environment — only when it is a
        // real file (a stale/wrong value must never break backups).
        if (is_string($override) && $override !== '' && is_file($override)) {
            return $override;
        }

        // 2. PATH.
        $found = (new ExecutableFinder)->find($name);
        if ($found !== null) {
            return $found;
        }

        // 3. Common install locations.
        foreach (self::commonBinaryLocations($name) as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /** Well-known install folders for the MySQL client binaries. */
    private static function commonBinaryLocations(string $name): array
    {
        $candidates = [];
        foreach (['/usr/bin', '/usr/local/bin', '/opt/homebrew/bin', '/usr/local/mysql/bin', '/opt/lampp/bin'] as $dir) {
            $candidates[] = $dir.'/'.$name;
        }
        // Windows: XAMPP (fixed path) and versioned WAMP / Laragon /
        // MySQL Server installs (glob the version folder).
        $candidates[] = 'C:\\xampp\\mysql\\bin\\'.$name.'.exe';
        foreach (glob('C:\\wamp64\\bin\\mysql\\mysql*\\bin', GLOB_ONLYDIR) ?: [] as $dir) {
            $candidates[] = $dir.'\\'.$name.'.exe';
        }
        foreach (glob('C:\\laragon\\bin\\mysql\\mysql*\\bin', GLOB_ONLYDIR) ?: [] as $dir) {
            $candidates[] = $dir.'\\'.$name.'.exe';
        }
        foreach (glob('C:\\Program Files\\MySQL\\MySQL Server *\\bin', GLOB_ONLYDIR) ?: [] as $dir) {
            $candidates[] = $dir.'\\'.$name.'.exe';
        }
        foreach (glob('C:\\Program Files (x86)\\MySQL\\MySQL Server *\\bin', GLOB_ONLYDIR) ?: [] as $dir) {
            $candidates[] = $dir.'\\'.$name.'.exe';
        }

        return $candidates;
    }

    /** MySQL and MariaDB share the same client tools and SQL dialect. */
    private static function isMysqlFamily(string $driver): bool
    {
        return in_array($driver, ['mysql', 'mariadb'], true);
    }

    /**
     * Create a backup. Returns the full path of the dump file.
     * Never leaks a raw database error: any failure becomes a
     * clear Bengali RuntimeException (the original error is
     * written to the log for diagnosis).
     */
    public static function create(): string
    {
        try {
            $path = self::directory().'/'.self::fileName();
            $driver = DB::connection()->getDriverName();

            $mysqldump = self::isMysqlFamily($driver) ? self::mysqldumpPath() : null;
            if ($mysqldump !== null) {
                self::dumpWithMysqldump($path, $mysqldump);
            } else {
                file_put_contents($path, self::dumpSql());
            }

            return $path;
        } catch (\Throwable $e) {
            Log::error('Database backup failed', ['error' => $e->getMessage()]);
            // Never leave a partial (e.g. 0-byte mysqldump) file
            // behind for a failed backup.
            if (isset($path) && is_file($path)) {
                @unlink($path);
            }
            throw new \RuntimeException(
                'ব্যাকআপ তৈরি করা যায়নি। MySQL সার্ভার চলছে কি না, .env-এর ডাটাবেস তথ্য ঠিক আছে কি না যাচাই করুন — বিস্তারিত কারণ laravel.log-এ লেখা হয়েছে।',
                0,
                $e
            );
        }
    }

    /** List backups, newest first: [['name','size','modified_at'], ...]. */
    public static function listBackups(): array
    {
        $files = glob(self::directory().'/*.sql') ?: [];
        rsort($files);

        return array_map(fn ($f) => [
            'name' => basename($f),
            'size' => filesize($f),
            'modified_at' => filemtime($f),
        ], $files);
    }

    /** Resolve a user-supplied name to a path inside the backup directory. */
    public static function resolvePath(string $name): ?string
    {
        $base = basename($name);
        if ($base === '' || ! str_ends_with($base, '.sql')) {
            return null;
        }
        $path = self::directory().'/'.$base;

        return is_file($path) ? $path : null;
    }

    /**
     * Restore a backup file. Returns true on success.
     * Throws RuntimeException when the file is missing or no restore
     * method is available for its format.
     */
    public static function restore(string $path): bool
    {
        if (! is_file($path)) {
            throw new \RuntimeException('ব্যাকআপ ফাইলটি পাওয়া যায়নি।');
        }

        $driver = DB::connection()->getDriverName();
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new \RuntimeException('ব্যাকআপ ফাইলটি পড়া যাচ্ছে না।');
        }

        // Dumps produced by our own PHP dumper start with this marker and
        // contain only DROP/CREATE/INSERT statements.
        $isOwnDump = str_starts_with(ltrim($sql), '-- MadrasaKhoj backup (php-dumper)');

        if (self::isMysqlFamily($driver) && ! $isOwnDump) {
            $mysql = self::mysqlPath();
            if ($mysql === null) {
                throw new \RuntimeException('এই ব্যাকআপ রিস্টোর করতে mysql কমান্ড লাগবে — সার্ভারে mysql পাওয়া যায়নি। .env-এ MYSQL_PATH= বসান (যেমন C:\\xampp\\mysql\\bin\\mysql.exe) অথবা mysql-কে PATH-এ আনুন।');
            }
            self::restoreWithMysqlCli($path, $mysql);
            return true;
        }

        if ($driver === 'sqlite' && self::findExecutable('sqlite3') && ! $isOwnDump) {
            self::restoreWithSqliteCli($path);
            return true;
        }

        if (! $isOwnDump) {
            throw new \RuntimeException('এই ফরম্যাটের ব্যাকআপ এখান থেকে রিস্টোর করা যাবে না — সার্ভারে mysql/sqlite3 কমান্ড লাগবে।');
        }

        try {
            self::restoreViaStatements($sql);
        } catch (\RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Database restore failed', ['error' => $e->getMessage()]);
            throw new \RuntimeException('রিস্টোর ব্যর্থ হয়েছে। বিস্তারিত কারণ laravel.log-এ লেখা হয়েছে।', 0, $e);
        }

        return true;
    }

    /** Execute the statements of one of our own dumps, one by one. */
    public static function restoreViaStatements(string $sql): void
    {
        // Strip comment lines first — otherwise the header comment glues
        // itself to the first DROP statement and that DROP gets skipped.
        $lines = array_filter(
            explode("\n", $sql),
            fn ($line) => ! str_starts_with(ltrim($line), '--')
        );
        $statements = array_filter(
            array_map('trim', explode(";\n", implode("\n", $lines))),
            fn ($s) => $s !== ''
        );

        $driver = DB::connection()->getDriverName();
        $off = self::isMysqlFamily($driver) ? 'SET FOREIGN_KEY_CHECKS=0' : 'PRAGMA foreign_keys = OFF';
        $on = self::isMysqlFamily($driver) ? 'SET FOREIGN_KEY_CHECKS=1' : 'PRAGMA foreign_keys = ON';

        // The FK toggle itself can throw (e.g. a dead connection) —
        // it must surface as a clear message, not a raw PDO error.
        try {
            DB::connection()->getPdo()->exec($off);
        } catch (\Throwable $e) {
            throw new \RuntimeException('রিস্টোর ব্যর্থ হয়েছে: ডাটাবেসের সাথে সংযোগ করা যাচ্ছে না।', 0, $e);
        }
        try {
            foreach ($statements as $statement) {
                // Allowlist: our own dumps contain only DROP / CREATE /
                // INSERT. Anything else (UPDATE, DELETE, GRANT, …) in a
                // file that merely starts with the marker line is
                // rejected BEFORE it is executed — a hand-crafted
                // "backup" must never run arbitrary SQL.
                if (! self::isAllowedRestoreStatement($statement)) {
                    Log::warning('Database restore rejected disallowed statement', [
                        'statement' => mb_substr($statement, 0, 500),
                    ]);
                    throw new \RuntimeException(
                        'রিস্টোর ব্যর্থ হয়েছে। ব্যাকআপ ফাইলে অনুমোদিত নয় এমন বিবৃতি আছে — বিস্তারিত কারণ laravel.log-এ লেখা হয়েছে।'
                    );
                }

                try {
                    DB::connection()->getPdo()->exec($statement);
                } catch (\Throwable $e) {
                    // Generic message to the user; the failing
                    // statement and the database error are logged
                    // server-side only — they must never reach the UI.
                    Log::error('Database restore failed', [
                        'error' => $e->getMessage(),
                        'statement' => mb_substr($statement, 0, 500),
                    ]);
                    throw new \RuntimeException(
                        'রিস্টোর ব্যর্থ হয়েছে। বিস্তারিত কারণ laravel.log-এ লেখা হয়েছে।',
                        0,
                        $e
                    );
                }
            }
        } finally {
            DB::connection()->getPdo()->exec($on);
        }
    }

    /** Only the statements our own dumper produces may be restored. */
    private static function isAllowedRestoreStatement(string $statement): bool
    {
        return (bool) preg_match('/^\s*(DROP\s+TABLE|CREATE\s+TABLE|INSERT\s+INTO)\b/i', $statement);
    }

    /** Pure-PHP SQL dump of every table (CREATE + INSERTs). */
    public static function dumpSql(): string
    {
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();
        $out = ["-- MadrasaKhoj backup (php-dumper)", '-- Created: '.now()->toDateTimeString(), ''];

        $tables = self::orderedTables();

        // DROP in reverse dependency order (children first), then CREATE
        // and INSERT in dependency order (parents first). This keeps the
        // dump restorable even when foreign-key enforcement is on and
        // cannot be switched off (e.g. inside a transaction).
        foreach (array_reverse($tables) as $table) {
            $out[] = "DROP TABLE IF EXISTS `{$table}`;";
        }
        $out[] = '';

        foreach ($tables as $table) {
            $create = self::createTableSql($table, $driver);
            if ($create !== null) {
                $out[] = rtrim($create, ';').';';
            }

            $rows = DB::table($table)->get();
            foreach ($rows as $row) {
                $columns = array_keys((array) $row);
                $values = array_map(fn ($v) => self::quoteValue($pdo, $v), array_values((array) $row));
                $cols = implode(', ', array_map(fn ($c) => "`{$c}`", $columns));
                $out[] = "INSERT INTO `{$table}` ({$cols}) VALUES (".implode(', ', $values).');';
            }
            $out[] = '';
        }

        return implode("\n", $out);
    }

    /**
     * Tables ordered so a table comes after every table it references
     * (topological sort on foreign keys, alphabetical tie-break).
     * E.g. districts before madrasahs, madrasahs before reviews.
     */
    public static function orderedTables(): array
    {
        $tables = collect(Schema::getTables())
            ->map(fn ($t) => is_array($t) ? ($t['name'] ?? null) : ($t->name ?? null))
            ->filter()
            ->reject(fn ($t) => $t === 'sqlite_sequence')
            ->sort()
            ->values()
            ->all();

        $deps = [];
        foreach ($tables as $table) {
            $referenced = [];
            foreach (Schema::getForeignKeys($table) as $fk) {
                $parent = $fk['foreign_table'] ?? null;
                if ($parent && $parent !== $table && in_array($parent, $tables, true)) {
                    $referenced[] = $parent;
                }
            }
            $deps[$table] = array_values(array_unique($referenced));
        }

        // Kahn's algorithm, alphabetical for determinism.
        $ordered = [];
        $remaining = $deps;
        while ($remaining !== []) {
            $ready = [];
            foreach ($remaining as $table => $parents) {
                if (array_diff($parents, $ordered) === []) {
                    $ready[] = $table;
                }
            }
            if ($ready === []) {
                // Cycle (should not happen here) — take the first
                // remaining table alphabetically and continue.
                $ready[] = array_key_first($remaining);
            }
            sort($ready);
            foreach ($ready as $table) {
                $ordered[] = $table;
                unset($remaining[$table]);
            }
        }

        return $ordered;
    }

    private static function createTableSql(string $table, string $driver): ?string
    {
        if ($driver === 'sqlite') {
            $row = DB::selectOne(
                "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?",
                [$table]
            );

            return $row?->sql;
        }

        $row = DB::selectOne("SHOW CREATE TABLE `{$table}`");
        if ($row === null) {
            return null;
        }
        $arr = (array) $row;

        return $arr['Create Table'] ?? null;
    }

    private static function quoteValue(\PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        $quoted = $pdo->quote((string) $value);

        return $quoted === false ? "''" : $quoted;
    }

    private static function findExecutable(string $name): ?string
    {
        return (new ExecutableFinder)->find($name);
    }

    private static function dumpWithMysqldump(string $path, string $binary): void
    {
        // The ACTIVE connection's credentials (mysql or mariadb —
        // XAMPP ships MariaDB, so the live connection may be either).
        $config = DB::connection()->getConfig();
        $process = new Process([
            $binary,
            '--host='.$config['host'],
            '--port='.(string) ($config['port'] ?? 3306),
            '--user='.$config['username'],
            '--single-transaction',
            '--routines',
            '--result-file='.$path,
            $config['database'],
        ], null, ['MYSQL_PWD' => $config['password'] ?? '']);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful() || ! is_file($path) || filesize($path) === 0) {
            // Fall back to the PHP dumper rather than failing the backup.
            Log::warning('mysqldump failed, falling back to PHP dumper', ['error' => trim($process->getErrorOutput())]);
            file_put_contents($path, self::dumpSql());
        }
    }

    private static function restoreWithMysqlCli(string $path, string $binary): void
    {
        $config = DB::connection()->getConfig();
        $process = new Process([
            $binary,
            '--host='.$config['host'],
            '--port='.(string) ($config['port'] ?? 3306),
            '--user='.$config['username'],
            $config['database'],
        ], null, ['MYSQL_PWD' => $config['password'] ?? '']);
        $process->setInput(file_get_contents($path));
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            Log::error('Database restore failed (mysql CLI)', ['error' => trim($process->getErrorOutput())]);
            throw new \RuntimeException('রিস্টোর ব্যর্থ হয়েছে। বিস্তারিত কারণ laravel.log-এ লেখা হয়েছে।');
        }
    }

    private static function restoreWithSqliteCli(string $path): void
    {
        $db = config('database.connections.sqlite.database');
        $process = new Process(['sqlite3', $db]);
        $process->setInput(file_get_contents($path));
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            Log::error('Database restore failed (sqlite3 CLI)', ['error' => trim($process->getErrorOutput())]);
            throw new \RuntimeException('রিস্টোর ব্যর্থ হয়েছে। বিস্তারিত কারণ laravel.log-এ লেখা হয়েছে।');
        }
    }
}
