<?php

declare(strict_types=1);

namespace Afree\Org\Support;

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
}
