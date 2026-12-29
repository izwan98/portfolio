<?php

namespace App\Support\HouseLedger;

use App\Models\HouseLedger\MonthlyEntry;
use Illuminate\Support\Carbon;

/** Builds a wa.me link. It only opens the chat with the text filled in; nothing is sent. */
class WhatsApp
{
    /** "012-345 6789" or "+60 12-345 6789" into "60123456789". Null when it cannot be a phone number. */
    public static function number(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '6'.$digits;
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : null;
    }

    public static function reminderLink(MonthlyEntry $entry, string $template): ?string
    {
        $number = self::number($entry->tenant?->phone);

        if ($number === null || $entry->outstanding() <= 0) {
            return null;
        }

        $text = strtr($template, [
            '{name}' => $entry->label,
            '{month}' => Carbon::createFromFormat('!Y-m', $entry->month)->format('F Y'),
            '{room}' => $entry->room?->name ?? 'your room',
            '{amount}' => Money::rm($entry->outstanding()),
        ]);

        return "https://wa.me/{$number}?text=".rawurlencode($text);
    }
}
