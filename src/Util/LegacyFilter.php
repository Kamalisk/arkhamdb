<?php

namespace App\Util;

/**
 * Drop-in for \App\Util\LegacyFilter::sanitizeString($value), deprecated since PHP 8.1.
 * Same output: tags and NUL bytes removed, ' and " encoded as &#39; / &#34;,
 * false for arrays/objects.
 */
final class LegacyFilter
{
    public static function sanitizeString(mixed $value, bool $encodeQuotes = true): string|false
    {
        if (is_array($value) || (is_object($value) && !method_exists($value, '__toString'))) {
            return false;
        }
        $value = str_replace("\0", '', strip_tags((string) $value));

        return $encodeQuotes ? str_replace(["'", '"'], ['&#39;', '&#34;'], $value) : $value;
    }

    /**
     * filter_var_array($array, FILTER_SANITIZE_STRING): every value sanitized, keys kept.
     * (The old calls passed FILTER_FLAG_NO_ENCODE_QUOTES as filter_var_array's third
     * argument, which is $add_empty, so quotes were encoded; keep that.)
     */
    public static function sanitizeArray(array $values): array
    {
        return array_map(fn ($v) => is_array($v) ? self::sanitizeArray($v) : self::sanitizeString($v), $values);
    }
}
