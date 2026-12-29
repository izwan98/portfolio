<?php

namespace App\Services\HouseLedger;

use App\Models\HouseLedger\LoanPayment;
use App\Models\HouseLedger\MonthlyEntry;
use Illuminate\Support\Collection;

/** The numbers shown at the top of the Month page. All amounts in sen. */
class MonthSummary
{
    public readonly int $rentExpected;

    public readonly int $rentCollected;

    /** Rent for the month if everyone still unpaid pays the amount on their line. */
    public readonly int $rentProjected;

    public readonly int $rentPaidCount;

    public readonly int $rentCount;

    public readonly int $billsTotal;

    public readonly int $billsToPay;

    public readonly int $loanTotal;

    public readonly int $loanToPay;

    /** @param Collection<int, MonthlyEntry> $rent @param Collection<int, MonthlyEntry> $bills */
    public function __construct(Collection $rent, Collection $bills, ?LoanPayment $loan)
    {
        $paid = fn ($line) => $line->isPaid();

        $this->rentExpected = (int) $rent->sum('expected_amount');
        $this->rentCollected = (int) $rent->filter($paid)->sum('amount');
        $this->rentProjected = (int) $rent->sum('amount');
        $this->rentPaidCount = $rent->filter($paid)->count();
        $this->rentCount = $rent->count();
        $this->billsTotal = (int) $bills->sum('amount');
        $this->billsToPay = (int) $bills->reject($paid)->sum('amount');
        $this->loanTotal = (int) ($loan?->amount ?? 0);
        $this->loanToPay = $loan && ! $loan->isPaid() ? (int) $loan->amount : 0;
    }

    public function toPay(): int
    {
        return $this->billsToPay + $this->loanToPay;
    }

    public function outgoings(): int
    {
        return $this->billsTotal + $this->loanTotal;
    }

    /** What comes out of my own pocket with the rent collected so far. Negative = surplus. */
    public function topUp(): int
    {
        return $this->outgoings() - $this->rentCollected;
    }

    /** The same figure once every tenant has paid. */
    public function topUpProjected(): int
    {
        return $this->outgoings() - $this->rentProjected;
    }

    public function rentPercent(): int
    {
        return $this->rentExpected > 0
            ? (int) min(100, round($this->rentCollected / $this->rentExpected * 100))
            : 0;
    }
}
