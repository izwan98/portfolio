<?php

namespace App\Support\HouseLedger;

/** Money is stored as integer sen. */
class Money
{
    public static function rm(int $sen, bool $symbol = true): string
    {
        $text = number_format(abs($sen) / 100, 2);

        return ($sen < 0 ? '-' : '').($symbol ? 'RM ' : '').$text;
    }

    /** "1,234.50" or "RM 400" from a form field into sen. */
    public static function toSen(string|int|float|null $ringgit): int
    {
        $clean = preg_replace('/[^0-9.]/', '', (string) $ringgit);

        return (int) round(((float) $clean) * 100);
    }

    /** Plain value for a number input, e.g. "260.00". */
    public static function input(int $sen): string
    {
        return number_format($sen / 100, 2, '.', '');
    }
}
