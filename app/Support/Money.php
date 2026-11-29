<?php

namespace App\Support;

/**
 * Money maths for SCHOOL OS fees & finance.
 *
 * All money is stored and computed as INTEGER PAISE. Never use floats for
 * money: convert at the boundary (form input / display) only.
 */
class Money
{
    /** Rupees (string/float/int from a form) -> integer paise. */
    public static function toPaise(mixed $rupees): int
    {
        if ($rupees === null || $rupees === '') {
            return 0;
        }

        // String arithmetic avoids float error on values like 19.99.
        $s = trim((string) $rupees);
        $negative = str_starts_with($s, '-');
        $s = ltrim($s, '+-');
        $s = str_replace([',', '₹', ' '], '', $s);
        if (! is_numeric($s)) {
            return 0;
        }
        [$whole, $frac] = array_pad(explode('.', $s, 2), 2, '0');
        $frac = substr(str_pad($frac, 3, '0'), 0, 3); // 3rd digit = rounding
        $paise = ((int) $whole) * 100 + (int) substr($frac, 0, 2);
        if ((int) substr($frac, 2, 1) >= 5) {
            $paise += 1;
        }

        return $negative ? -$paise : $paise;
    }

    /** Integer paise -> rupees as a plain decimal string with 2 places (no grouping — safe for form values). */
    public static function fromPaise(int $paise): string
    {
        $sign = $paise < 0 ? '-' : '';
        $abs = abs($paise);

        return $sign.intdiv($abs, 100).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Integer paise -> display string, e.g. ₹1,23,456.00 (Indian grouping). */
    public static function format(int $paise, string $currency = 'INR'): string
    {
        $sign = $paise < 0 ? '-' : '';
        $abs = abs($paise);
        $rupees = intdiv($abs, 100);
        $p = str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
        // Indian digit grouping: last 3, then groups of 2.
        $s = (string) $rupees;
        $len = strlen($s);
        if ($len > 3) {
            $last3 = substr($s, -3);
            $rest = substr($s, 0, $len - 3);
            $rest = preg_replace('/(\d)(?=(\d{2})+$)/', '$1,', $rest);
            $s = $rest.','.$last3;
        }
        $symbol = $currency === 'INR' ? '₹' : $currency.' ';

        return $sign.$symbol.$s.'.'.$p;
    }

    /** Percentage of a paise amount, rounded half-up to the nearest paise. */
    public static function percentOf(int $paise, float $percent): int
    {
        return (int) round($paise * $percent / 100);
    }
}
