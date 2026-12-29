<?php

namespace App\Services\HouseLedger;

use App\Models\HouseLedger\Loan;
use App\Models\HouseLedger\LoanPayment;
use App\Models\HouseLedger\MonthlyEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** One calendar year on a cash basis: only money actually received or paid counts. In sen. */
class YearReview
{
    /** @var Collection<int, array{month: string, date: Carbon, exists: bool, in: int, bills: int, loan: int, out: int, net: int, open: int}> */
    public readonly Collection $months;

    public readonly Collection $entries;

    public readonly Collection $loans;

    public function __construct(public readonly int $year)
    {
        $this->entries = MonthlyEntry::with('room')->where('month', 'like', "{$year}-%")->orderBy('month')->orderBy('id')->get();
        $this->loans = LoanPayment::where('month', 'like', "{$year}-%")->orderBy('month')->get();

        $entries = $this->entries->groupBy('month');
        $loans = $this->loans->groupBy('month');

        $this->months = collect(range(1, 12))->map(function (int $m) use ($year, $entries, $loans) {
            $month = sprintf('%d-%02d', $year, $m);
            $lines = $entries->get($month, collect());
            $loan = $loans->get($month, collect());
            $paid = $lines->filter->isPaid();
            $in = (int) $paid->where('kind', MonthlyEntry::RENT)->sum('amount');
            $bills = (int) $paid->where('kind', MonthlyEntry::BILL)->sum('amount');
            $instalment = (int) $loan->filter->isPaid()->sum('amount');

            return [
                'month' => $month,
                'date' => Carbon::createFromFormat('!Y-m', $month),
                'exists' => $lines->isNotEmpty() || $loan->isNotEmpty(),
                'in' => $in,
                'bills' => $bills,
                'loan' => $instalment,
                'out' => $bills + $instalment,
                'net' => $in - $bills - $instalment,
                'open' => $month <= now()->format('Y-m')
                    ? (int) $lines->concat($loan)->sum(fn ($line) => $line->outstanding())
                    : 0,
            ];
        });
    }

    public function total(string $key): int
    {
        return (int) $this->months->sum($key);
    }

    /** Longest bar on the page, so all months share one scale. */
    public function peak(): int
    {
        return max(1, $this->months->max('in'), $this->months->max('out'));
    }

    /** Paid bills by name: total, how many months, average. */
    public function bills(): Collection
    {
        return $this->entries->where('kind', MonthlyEntry::BILL)->filter->isPaid()->groupBy('label')->map(fn ($lines) => [
            'total' => (int) $lines->sum('amount'),
            'count' => $lines->count(),
            'average' => (int) round($lines->avg('amount')),
            'estimate' => (int) round($lines->avg('expected_amount')),
        ]);
    }

    /** Empty slots up to this month: slot-months and the rent they would have brought in. */
    public function vacancies(): Collection
    {
        return $this->entries->where('kind', MonthlyEntry::VACANCY)
            ->where('month', '<=', now()->format('Y-m'))
            ->groupBy('label')
            ->map(fn ($lines) => ['slots' => (int) $lines->sum('slots'), 'lost' => (int) $lines->sum('expected_amount')]);
    }

    public function loanProgress(): ?array
    {
        $loan = Loan::first();

        return $loan ? [
            'made' => LoanPayment::where('loan_id', $loan->id)->where('status', 'paid')->count(),
            'term' => $loan->term_months,
        ] : null;
    }
}
