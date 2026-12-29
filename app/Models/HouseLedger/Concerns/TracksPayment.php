<?php

namespace App\Models\HouseLedger\Concerns;

use Illuminate\Support\Carbon;

/** Shared by MonthlyEntry and LoanPayment: amount, status, paid date, note. */
trait TracksPayment
{
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /** Nobody has edited or ticked this line, so changes in Settings may still update it. */
    public function isUntouched(): bool
    {
        return ! $this->isPaid() && $this->amount === $this->expected_amount && blank($this->note);
    }

    public function markPaid(?Carbon $on = null): void
    {
        $this->status = 'paid';
        $this->paid_on = $on ?? $this->paid_on ?? today();
    }

    public function markUnpaid(): void
    {
        $this->status = 'unpaid';
        $this->paid_on = null;
    }
}
