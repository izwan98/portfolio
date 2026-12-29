<?php

namespace App\Models\HouseLedger;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'estimated_amount', 'starts_month', 'is_active', 'sort_order'])]
class Bill extends Model
{
    protected $table = 'ledger_bills';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeDueIn(Builder $query, string $month): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_month')->orWhere('starts_month', '<=', $month));
    }
}
