<?php

namespace App\Console\Commands;

use App\Models\HouseLedger\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ledger:user {email?} {--password= : leave out to be asked}')]
#[Description('Create the single login, or change its email and password')]
class SetLedgerUser extends Command
{
    public function handle(): int
    {
        $user = User::first() ?? new User(['name' => config('house-ledger.user.name')]);
        $user->email = $this->argument('email') ?? $user->email ?? config('house-ledger.user.email');
        $password = $this->option('password') ?: $this->secret('New password (min 8 characters)');

        if (strlen((string) $password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user->password = $password;
        $user->save();
        $this->info("Login saved for {$user->email}.");

        return self::SUCCESS;
    }
}
