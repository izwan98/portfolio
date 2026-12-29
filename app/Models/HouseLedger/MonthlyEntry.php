<?php

namespace App\Models\HouseLedger;

use App\Models\HouseLedger\Concerns\TracksPayment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['month', 'kind', 'room_id', 'tenant_id', 'bill_id', 'label', 'slots', 'expected_amount', 'amount', 'status', 'paid_on', 'note'])]
class MonthlyEntry extends Model
{
    use TracksPayment;

    protected $table = 'ledger_monthly_entries';

    public const RENT = 'rent';

    public const BILL = 'bill';

    public const VACANCY = 'vacancy';

    protected function casts(): array
    {
        return ['paid_on' => 'date'];
    }

    /** Unpaid amount, or for rent marked paid with less than expected, the part still owed. */
    public function outstanding(): int
    {
        return match (true) {
            $this->kind === self::VACANCY => 0,
            ! $this->isPaid() => $this->amount,
            $this->kind === self::RENT => max(0, $this->expected_amount - $this->amount),
            default => 0,
        };
    }

    /** Lines that still need something: unpaid, or rent paid short. */
    public function scopeOpen(Builder $query): void
    {
        $query->where('kind', '!=', self::VACANCY)->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q->where('status', 'unpaid')->where('amount', '>', 0))
            ->orWhere(fn (Builder $q) => $q->where('kind', self::RENT)->where('status', 'paid')->whereColumn('amount', '<', 'expected_amount')));
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }
}
