<?php

namespace App\Support;

class CsvHelper
{
    /**
     * Neutralize spreadsheet formula injection (=, +, -, @, tab, CR) on string cells.
     * Pure numeric values (including negative numbers like -42.50) are preserved as-is.
     */
    public static function sanitizeCell(mixed $value): mixed
    {
        if ($value === null || is_int($value) || is_float($value) || is_bool($value)) {
            return $value;
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        $trimmed = trim($str);
        if (is_numeric($trimmed)) {
            return $str;
        }

        // Prefix cells starting with formula triggers (including after leading whitespace/control chars)
        if (preg_match('/^[\x00-\x20]*[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Sanitize every cell in an exported row.
     */
    public static function sanitizeRow(array $row): array
    {
        return array_map([self::class, 'sanitizeCell'], $row);
    }

    /**
     * Write a sanitized CSV row to a stream handle.
     */
    public static function putCsv($handle, array $row): int|false
    {
        return fputcsv($handle, self::sanitizeRow($row));
    }
}
