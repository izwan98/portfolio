<?php

namespace App\Models\HouseLedger;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'principal', 'annual_rate', 'term_months', 'monthly_payment', 'starts_month'])]
class Loan extends Model
{
    protected $table = 'ledger_loans';

    protected function casts(): array
    {
        return ['annual_rate' => 'float'];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(LoanPayment::class);
    }

    public function hasStartedBy(string $month): bool
    {
        return $this->starts_month !== null && $this->starts_month <= $month;
    }

    /** Standard amortised instalment in sen, for when the terms change in Settings. */
    public static function instalment(int $principal, float $annualRate, int $termMonths): int
    {
        $rate = $annualRate / 100 / 12;

        if ($rate == 0.0) {
            return (int) round($principal / $termMonths);
        }

        return (int) round($principal * $rate / (1 - (1 + $rate) ** -$termMonths));
    }
}
