<?php

namespace App\Core\Support;

/**
 * Bangladeshi mobile number helpers. Accepts both 11-digit local numbers (017XXXXXXXX)
 * and numbers with the Bangladesh country code (+88017XXXXXXXX, 88017XXXXXXXX, 0088017XXXXXXXX,
 * +880 017XXXXXXXX) and normalizes them to canonical 01XXXXXXXXX for exact indexed lookups.
 */
final class Phone
{
    /** Validation regex for a normalized BD mobile number. */
    public const PATTERN = '/^01[3-9]\d{8}$/';

    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        // Strip international prefix 00880 -> 880
        if (str_starts_with($digits, '00880')) {
            $digits = substr($digits, 2);
        }

        // Handle +880 01XXXXXXXXX (14 digits) -> 01XXXXXXXXX
        if (str_starts_with($digits, '88001') && strlen($digits) === 14) {
            $digits = substr($digits, 3);
        } elseif (str_starts_with($digits, '880') && strlen($digits) === 13) {
            // Standard +8801XXXXXXXXX / 8801XXXXXXXXX -> 01XXXXXXXXX
            $digits = '0'.substr($digits, 3);
        }

        return $digits === '' ? null : $digits;
    }
}
