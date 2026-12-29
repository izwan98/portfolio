<?php

namespace App\Http\Controllers\HouseLedger;

use App\Http\Controllers\Controller;
use App\Models\HouseLedger\MonthlyEntry;
use App\Services\HouseLedger\YearReview;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReviewController extends Controller
{
    public function show(?int $year = null): View
    {
        $first = MonthlyEntry::min('month');
        $year ??= max(now()->year, (int) substr($first ?? '0', 0, 4));

        return view('house-ledger.review', ['review' => new YearReview($year), 'year' => $year]);
    }

    public function export(int $year): StreamedResponse
    {
        $review = new YearReview($year);
        $lines = $review->entries->where('kind', '!=', MonthlyEntry::VACANCY)->concat($review->loans)->sortBy('month');

        return response()->streamDownload(function () use ($lines) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Month', 'Type', 'Name', 'Room', 'Expected (RM)', 'Amount (RM)', 'Status', 'Paid on', 'Note'], escape: '');

            // A leading = + - @ would be run as a formula by Excel or Sheets.
            $text = fn (?string $value) => preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'".$value : (string) $value;

            foreach ($lines as $line) {
                $isEntry = $line instanceof MonthlyEntry;
                fputcsv($out, [
                    $line->month,
                    $isEntry ? $line->kind : 'loan',
                    $text($isEntry ? $line->label : 'House loan'),
                    $text($isEntry ? $line->room?->name : null),
                    number_format($line->expected_amount / 100, 2, '.', ''),
                    number_format($line->amount / 100, 2, '.', ''),
                    $line->status,
                    $line->paid_on?->format('Y-m-d'),
                    $text($line->note),
                ], escape: '');
            }

            fclose($out);
        }, "house-ledger-{$year}.csv", ['Content-Type' => 'text/csv']);
    }
}
