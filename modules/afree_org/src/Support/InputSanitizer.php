<?php

declare(strict_types=1);

namespace Afree\Org\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Centralizes input sanitization (stored XSS) and safe PostgreSQL LIKE pattern
 * escaping (SQLi / wildcard injection) for afree_org.
 */
final class InputSanitizer
{
    public static function cleanText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $stripped = strip_tags($value);
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $stripped);

        return trim($cleaned ?? $stripped);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public static function cleanArray(array $data, array $fields): array
    {
        foreach ($fields as $field) {
            if (array_key_exists($field, $data) && (is_string($data[$field]) || $data[$field] === null)) {
                $data[$field] = self::cleanText($data[$field]);
            }
        }

        return $data;
    }

    /**
     * Escapes LIKE wildcards with "!" for PostgreSQL under PHP 8.3 PDO.
     */
    public static function likePattern(string $query): string
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower(trim($query)));

        return '%'.$escaped.'%';
    }

    /**
     * Applies a parameterized case-insensitive LIKE search across safe columns.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  non-empty-list<string>  $columns
     */
    public static function applyLikeSearch(Builder $query, ?string $rawQuery, array $columns): void
    {
        $search = self::cleanText($rawQuery);
        if ($search === null || $search === '') {
            return;
        }

        $pattern = self::likePattern($search);
        $query->where(static function (Builder $builder) use ($columns, $pattern): void {
            foreach ($columns as $index => $column) {
                $clause = sprintf("LOWER(COALESCE(%s, '')) LIKE ? ESCAPE '!'", $column);
                if ($index === 0) {
                    $builder->whereRaw($clause, [$pattern]);
                } else {
                    $builder->orWhereRaw($clause, [$pattern]);
                }
            }
        });
    }
}
