<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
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

    /** Create a backup. Returns the full path of the dump file. */
    public static function create(): string
    {
        $path = self::directory().'/'.self::fileName();
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql' && self::findExecutable('mysqldump')) {
            self::dumpWithMysqldump($path);
        } else {
            file_put_contents($path, self::dumpSql());
        }

        return $path;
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

        if ($driver === 'mysql' && self::findExecutable('mysql') && ! $isOwnDump) {
            self::restoreWithMysqlCli($path);
            return true;
        }

        if ($driver === 'sqlite' && self::findExecutable('sqlite3') && ! $isOwnDump) {
            self::restoreWithSqliteCli($path);
            return true;
        }

        if (! $isOwnDump) {
            throw new \RuntimeException('এই ফরম্যাটের ব্যাকআপ এখান থেকে রিস্টোর করা যাবে না — সার্ভারে mysql/sqlite3 কমান্ড লাগবে।');
        }

        self::restoreViaStatements($sql);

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
        $off = $driver === 'mysql' ? 'SET FOREIGN_KEY_CHECKS=0' : 'PRAGMA foreign_keys = OFF';
        $on = $driver === 'mysql' ? 'SET FOREIGN_KEY_CHECKS=1' : 'PRAGMA foreign_keys = ON';

        DB::connection()->getPdo()->exec($off);
        try {
            foreach ($statements as $statement) {
                try {
                    DB::connection()->getPdo()->exec($statement);
                } catch (\Throwable $e) {
                    throw new \RuntimeException(
                        'রিস্টোর ব্যর্থ হয়েছে ('.mb_substr($statement, 0, 120).'...): '.$e->getMessage(),
                        0,
                        $e
                    );
                }
            }
        } finally {
            DB::connection()->getPdo()->exec($on);
        }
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

    private static function dumpWithMysqldump(string $path): void
    {
        $config = config('database.connections.mysql');
        $process = new Process([
            'mysqldump',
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
            file_put_contents($path, self::dumpSql());
        }
    }

    private static function restoreWithMysqlCli(string $path): void
    {
        $config = config('database.connections.mysql');
        $process = new Process([
            'mysql',
            '--host='.$config['host'],
            '--port='.(string) ($config['port'] ?? 3306),
            '--user='.$config['username'],
            $config['database'],
        ], null, ['MYSQL_PWD' => $config['password'] ?? '']);
        $process->setInput(file_get_contents($path));
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \RuntimeException('রিস্টোর ব্যর্থ হয়েছে: '.trim($process->getErrorOutput()));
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
            throw new \RuntimeException('রিস্টোর ব্যর্থ হয়েছে: '.trim($process->getErrorOutput()));
        }
    }
}
