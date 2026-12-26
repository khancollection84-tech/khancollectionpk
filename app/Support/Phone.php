<?php

namespace App\Support;

/** Pakistani mobile-number helper: "0300-1234567", "+92 300 1234567" and "923001234567" all normalize identically. */
class Phone
{
    /** @return string|null `923XXXXXXXXX` (12 digits) or null when it is not a valid PK mobile number. */
    public static function normalize(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0092')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '92')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^3\d{9}$/', $digits) === 1 ? '92'.$digits : null;
    }
}
