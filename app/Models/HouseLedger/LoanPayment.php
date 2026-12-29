<?php

namespace App\Models\HouseLedger;

use App\Models\HouseLedger\Concerns\TracksPayment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['loan_id', 'month', 'expected_amount', 'amount', 'status', 'paid_on', 'note'])]
class LoanPayment extends Model
{
    use TracksPayment;

    protected $table = 'ledger_loan_payments';

    protected function casts(): array
    {
        return ['paid_on' => 'date'];
    }

    public function outstanding(): int
    {
        return $this->isPaid() ? 0 : $this->amount;
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }
}
