<?php

namespace App\Support;

class CurrencyInput
{
    /**
     * Normalisasi string angka berformat ribuan Indonesia (mis. "1.000.000" -> "1000000")
     * tanpa mengubah input tidak valid seperti angka negatif, desimal, atau huruf.
     */
    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $trimmed) === 1) {
            return str_replace('.', '', $trimmed);
        }

        return $value;
    }

    /**
     * Format angka integer untuk nilai awal input di Blade (mis. 1000000 -> "1.000.000").
     */
    public static function formatForDisplay(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $normalized = self::normalize($value);
        if (is_int($normalized) || (is_string($normalized) && ctype_digit($normalized))) {
            return number_format((int) $normalized, 0, ',', '.');
        }

        return (string) $value;
    }
}
