<?php

namespace App\Models\HouseLedger;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'capacity', 'rent_per_person', 'sort_order'])]
class Room extends Model
{
    protected $table = 'ledger_rooms';

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }
}
