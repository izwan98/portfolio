<?php

namespace App\Models\HouseLedger;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable(['room_id', 'name', 'phone', 'moved_in_on', 'moved_out_on', 'contract_ends_on', 'security_deposit', 'utility_deposit', 'deposits_returned_on'])]
class Tenant extends Model
{
    protected $table = 'ledger_tenants';

    protected function casts(): array
    {
        return [
            'moved_in_on' => 'date',
            'moved_out_on' => 'date',
            'contract_ends_on' => 'date',
            'deposits_returned_on' => 'date',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(MonthlyEntry::class);
    }

    public function hasLeft(): bool
    {
        return $this->moved_out_on !== null && $this->moved_out_on->lt(today());
    }

    /** Deposit money still with me, in sen. */
    public function depositsHeld(): int
    {
        return $this->deposits_returned_on ? 0 : $this->security_deposit + $this->utility_deposit;
    }

    /** Tenants who lived here for any part of the given 'YYYY-MM' month. */
    public function scopeLivingDuring(Builder $query, string $month): void
    {
        $start = Carbon::createFromFormat('!Y-m', $month);
        $end = $start->copy()->endOfMonth();

        $query
            ->where(fn (Builder $q) => $q->whereNull('moved_in_on')->orWhereDate('moved_in_on', '<=', $end))
            ->where(fn (Builder $q) => $q->whereNull('moved_out_on')->orWhereDate('moved_out_on', '>=', $start));
    }
}
