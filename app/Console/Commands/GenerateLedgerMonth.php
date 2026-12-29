<?php

namespace App\Console\Commands;

use App\Services\HouseLedger\MonthGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ledger:generate-month {month? : YYYY-MM, defaults to the current month}')]
#[Description('Create the rent, bill and loan lines for a month')]
class GenerateLedgerMonth extends Command
{
    public function handle(MonthGenerator $generator): int
    {
        $month = $this->argument('month') ?? now()->format('Y-m');

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $this->error('Month must look like 2027-01.');

            return self::FAILURE;
        }

        $added = $generator->generate($month);
        $this->info($added > 0 ? "{$month}: added {$added} lines." : "{$month}: nothing to add.");

        return self::SUCCESS;
    }
}
