<?php

namespace App\Models\HouseLedger;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** The House Ledger login. Kept apart from App\Models\User so no other account can open the ledger. */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    protected $table = 'ledger_users';

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
