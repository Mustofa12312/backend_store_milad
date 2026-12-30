<?php

namespace App\Support;

/** Converts between stored amounts (87500.00) and the way people write them (87.500). */
class Rupiah
{
    /** Alpine mask that adds the separators while typing. */
    public const MASK = "\$money(\$input, ',', '.', 2)";

    public static function format(mixed $value): ?string
    {
        $amount = self::parse($value);

        if ($amount === null || is_string($amount)) {
            return $amount;
        }

        $decimals = abs($amount - round($amount)) >= 0.005 ? 2 : 0;

        return number_format($amount, $decimals, ',', '.');
    }

    /** Text that is not an amount is returned untouched, so validation can reject it. */
    public static function parse(mixed $value): float|string|null
    {
        if (blank($value)) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $text = trim((string) $value);

        // Database decimals have two places ("87500.00"), so groups of three are always separators.
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d*)?$|^-?\d+,\d*$/', $text)) {
            $text = rtrim(str_replace(['.', ','], ['', '.'], $text), '.');
        }

        return is_numeric($text) ? (float) $text : $text;
    }
}
