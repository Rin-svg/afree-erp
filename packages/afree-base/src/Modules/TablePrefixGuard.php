<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

use Afree\Base\Modules\Exceptions\ModuleStateException;
use Illuminate\Database\Connection;

/**
 * While a module's migrations run, inspects every SQL statement and refuses
 * the ones that create, alter, drop, write to or reference (foreign key) a
 * table outside the module's prefix. The statement is refused before it is
 * executed, and the installation transaction rolls back.
 *
 * Allowed outside the prefix: the Laravel migrations repository table and
 * SQLite's temporary "__temp__<table>" copies used to alter columns.
 */
final class TablePrefixGuard
{
    private const array TABLE_PATTERNS = [
        '/\bcreate\s+(?:temporary\s+)?table\s+(?:if\s+not\s+exists\s+)?([\w.]+)/',
        '/\balter\s+table\s+(?:if\s+exists\s+)?(?:only\s+)?([\w.]+)/',
        '/\brename\s+to\s+([\w.]+)/',
        '/\bdrop\s+table\s+(?:if\s+exists\s+)?([\w.,\s]+?)(?:\s+cascade|\s+restrict|$)/',
        '/\btruncate\s+(?:table\s+)?([\w.]+)/',
        '/\bcreate\s+(?:unique\s+)?index\s+(?:if\s+not\s+exists\s+)?[\w.]*\s*on\s+([\w.]+)/',
        '/\binsert\s+(?:or\s+\w+\s+)?into\s+([\w.]+)/',
        '/^\s*update\s+([\w.]+)/',
        '/\bdelete\s+from\s+([\w.]+)/',
        '/\breferences\s+([\w.]+)/',
        '/\bcomment\s+on\s+table\s+([\w.]+)/',
    ];

    /** @var array<int, true> connections already instrumented */
    private array $attached = [];

    private ?string $moduleId = null;

    private ?string $prefix = null;

    public function __construct(
        private readonly string $migrationsTable = 'migrations',
    ) {}

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function guard(Connection $connection, string $moduleId, string $prefix, callable $callback): mixed
    {
        $this->attach($connection);
        $this->moduleId = $moduleId;
        $this->prefix = $prefix;

        try {
            return $callback();
        } finally {
            $this->moduleId = null;
            $this->prefix = null;
        }
    }

    /**
     * Tables a statement touches, lower-cased and without schema or quotes.
     *
     * @return list<string>
     */
    public static function tablesIn(string $sql): array
    {
        $normalized = strtolower((string) preg_replace('/["`\[\]]/', '', $sql));
        $tables = [];

        foreach (self::TABLE_PATTERNS as $pattern) {
            if (preg_match_all($pattern, $normalized, $matches) === false) {
                continue;
            }

            foreach ($matches[1] as $match) {
                foreach (explode(',', $match) as $name) {
                    $name = trim($name);

                    if ($name === '') {
                        continue;
                    }

                    $segments = explode('.', $name);
                    $tables[] = end($segments);
                }
            }
        }

        return array_values(array_unique($tables));
    }

    private function attach(Connection $connection): void
    {
        $id = spl_object_id($connection);

        if (isset($this->attached[$id])) {
            return;
        }

        $this->attached[$id] = true;
        $connection->beforeExecuting(function (string $query): void {
            $this->inspect($query);
        });
    }

    private function inspect(string $sql): void
    {
        if ($this->prefix === null) {
            return;
        }

        foreach (self::tablesIn($sql) as $table) {
            if ($this->allowed($table)) {
                continue;
            }

            throw new ModuleStateException(
                "Migration of module [{$this->moduleId}] touches table [{$table}] outside its prefix [{$this->prefix}] and without declared prefix: {$sql}",
            );
        }
    }

    private function allowed(string $table): bool
    {
        $table = (string) preg_replace('/^__temp__/', '', $table);

        return $table === $this->migrationsTable || str_starts_with($table, (string) $this->prefix);
    }
}
