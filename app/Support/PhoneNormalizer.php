<?php

namespace App\Support;

class PhoneNormalizer
{
    public static function normalize(?string $phone): string
    {
        if (! $phone) {
            return '';
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    public static function matches(?string $storedPhone, ?string $inputPhone): bool
    {
        $a = self::normalize($storedPhone);
        $b = self::normalize($inputPhone);

        return $a !== '' && hash_equals($a, $b);
    }

    public static function isValidIndonesianWhatsApp(?string $phone): bool
    {
        $normalized = self::normalize($phone);

        return (bool) preg_match('/^628[1-9][0-9]{7,11}$/', $normalized);
    }
}
