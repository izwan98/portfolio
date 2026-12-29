<?php

namespace Database\Seeders;

use App\Models\HouseLedger\Bill;
use App\Models\HouseLedger\Loan;
use App\Models\HouseLedger\Room;
use App\Models\HouseLedger\User;
use App\Services\HouseLedger\MonthGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Made-up sample data. This repo is public: keep real names and amounts in the database only. */
class HouseLedgerSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedUser();

        // name, capacity, rent per person (sen), tenants living there now.
        $rooms = [
            ['Master Bedroom', 2, 50000, ['Tenant A', 'Tenant B']],
            ['Middle Room', 2, 0, []],                       // empty, rent not set yet
            ['Front Room', 1, 60000, ['Tenant C']],
            ['Study Room', 1, 45000, ['Tenant E']],
            ['Garden Room', 1, 40000, ['Tenant D']],
        ];

        foreach ($rooms as $i => [$name, $capacity, $rent, $tenants]) {
            $room = Room::create([
                'name' => $name,
                'capacity' => $capacity,
                'rent_per_person' => $rent,
                'sort_order' => $i + 1,
            ]);

            foreach ($tenants as $tenant) {
                $room->tenants()->create(['name' => $tenant]);
            }
        }

        // Estimates, editable per month. Bills start counting from January 2027.
        $bills = ['Maintenance' => 15000, 'Electricity' => 12000, 'Water' => 5000, 'Internet' => 13000];
        $order = 0;

        foreach ($bills as $name => $estimate) {
            Bill::create([
                'name' => $name,
                'estimated_amount' => $estimate,
                'starts_month' => '2027-01',
                'sort_order' => ++$order,
            ]);
        }

        // RM 500,000 at 5% over 30 years, first repayment January 2027.
        Loan::create([
            'name' => 'House loan',
            'principal' => 50000000,
            'annual_rate' => 5,
            'term_months' => 360,
            'monthly_payment' => Loan::instalment(50000000, 5, 360), // 268411 = RM 2,684.11
            'starts_month' => '2027-01',
        ]);

        app(MonthGenerator::class)->generate(max(now()->format('Y-m'), '2027-01')); // the ledger starts in January 2027
    }

    private function seedUser(): void
    {
        $password = config('house-ledger.user.password');
        $generated = $password === null || $password === '';

        User::create([
            'name' => config('house-ledger.user.name'),
            'email' => config('house-ledger.user.email'),
            'password' => $generated ? ($password = Str::password(16, symbols: false)) : $password,
        ]);

        if ($generated && $this->command) {
            $this->command->warn('Login: '.config('house-ledger.user.email').'  password: '.$password);
            $this->command->warn('Shown once. Change it with: php artisan ledger:user');
        }
    }
}
