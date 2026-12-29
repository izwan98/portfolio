<?php

namespace App\Services\HouseLedger;

use App\Models\HouseLedger\Bill;
use App\Models\HouseLedger\Loan;
use App\Models\HouseLedger\LoanPayment;
use App\Models\HouseLedger\MonthlyEntry;
use App\Models\HouseLedger\Room;
use App\Models\HouseLedger\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Builds the checklist for one month from rooms, tenants, recurring bills and the loan.
 * generate() is safe to run again: it adds missing lines and never touches rent, bill or loan
 * lines that exist. applySettings() is run after a change in Settings; it also updates lines
 * nobody has edited or ticked yet, from the current month onwards.
 */
class MonthGenerator
{
    /** @return int number of lines added */
    public function generate(string $month): int
    {
        return DB::transaction(function () use ($month) {
            $added = 0;
            $rooms = Room::orderBy('sort_order')->get();
            $tenants = Tenant::livingDuring($month)->orderBy('id')->get()->groupBy('room_id');

            foreach ($rooms as $room) {
                $living = $tenants->get($room->id, collect());

                foreach ($living as $tenant) {
                    $added += $this->addOnce(
                        ['month' => $month, 'kind' => MonthlyEntry::RENT, 'tenant_id' => $tenant->id],
                        [
                            'room_id' => $room->id,
                            'label' => $tenant->name,
                            'expected_amount' => $room->rent_per_person,
                            'amount' => $room->rent_per_person,
                        ],
                    );
                }

                $added += $this->recordEmptySlots($month, $room, $room->capacity - $living->count());
            }

            foreach (Bill::dueIn($month)->orderBy('sort_order')->get() as $bill) {
                $added += $this->addOnce(
                    ['month' => $month, 'kind' => MonthlyEntry::BILL, 'bill_id' => $bill->id],
                    [
                        'label' => $bill->name,
                        'expected_amount' => $bill->estimated_amount,
                        'amount' => $bill->estimated_amount,
                    ],
                );
            }

            $loan = Loan::first();

            if ($loan?->hasStartedBy($month)) {
                $payment = LoanPayment::firstOrCreate(
                    ['loan_id' => $loan->id, 'month' => $month],
                    ['expected_amount' => $loan->monthly_payment, 'amount' => $loan->monthly_payment],
                );
                $added += (int) $payment->wasRecentlyCreated;
            }

            return $added;
        });
    }

    public function applySettings(): void
    {
        DB::transaction(function () {
            $from = now()->format('Y-m');

            // A corrected name shows everywhere, including past months.
            foreach (Tenant::all() as $tenant) {
                MonthlyEntry::where('tenant_id', $tenant->id)->update(['label' => $tenant->name]);
            }

            foreach (Bill::all() as $bill) {
                MonthlyEntry::where('bill_id', $bill->id)->update(['label' => $bill->name]);
            }

            $months = MonthlyEntry::where('month', '>=', $from)->distinct()->pluck('month');

            foreach ($months as $month) {
                $this->updateUntouchedLines($month);
                $this->generate($month);
            }
        });
    }

    private function updateUntouchedLines(string $month): void
    {
        $tenants = Tenant::livingDuring($month)->with('room')->get()->keyBy('id');
        $bills = Bill::dueIn($month)->get()->keyBy('id');

        foreach (MonthlyEntry::where('month', $month)->where('kind', '!=', MonthlyEntry::VACANCY)->get() as $entry) {
            if (! $entry->isUntouched()) {
                continue;
            }

            if ($entry->kind === MonthlyEntry::RENT) {
                $tenant = $tenants->get($entry->tenant_id);
                $tenant
                    ? $entry->update([
                        'room_id' => $tenant->room_id,
                        'expected_amount' => $tenant->room->rent_per_person,
                        'amount' => $tenant->room->rent_per_person,
                    ])
                    : $entry->delete();
            } else {
                $bill = $bills->get($entry->bill_id);
                $bill
                    ? $entry->update(['expected_amount' => $bill->estimated_amount, 'amount' => $bill->estimated_amount])
                    : $entry->delete();
            }
        }

        // Rooms that were deleted no longer have empty slots.
        MonthlyEntry::where('month', $month)->where('kind', MonthlyEntry::VACANCY)->whereNull('room_id')->delete();

        $loan = Loan::first();

        foreach (LoanPayment::where('month', $month)->get() as $payment) {
            if ($payment->isUntouched()) {
                $loan?->hasStartedBy($month)
                    ? $payment->update(['expected_amount' => $loan->monthly_payment, 'amount' => $loan->monthly_payment])
                    : $payment->delete();
            }
        }
    }

    /** Empty slots are recalculated every time, so a new tenant fills the gap straight away. */
    private function recordEmptySlots(string $month, Room $room, int $empty): int
    {
        $match = ['month' => $month, 'kind' => MonthlyEntry::VACANCY, 'room_id' => $room->id];

        if ($empty <= 0) {
            MonthlyEntry::where($match)->delete();

            return 0;
        }

        return (int) MonthlyEntry::updateOrCreate($match, [
            'label' => $room->name,
            'slots' => $empty,
            'expected_amount' => $empty * $room->rent_per_person,
        ])->wasRecentlyCreated;
    }

    public function exists(string $month): bool
    {
        return MonthlyEntry::where('month', $month)->exists()
            || LoanPayment::where('month', $month)->exists();
    }

    private function addOnce(array $match, array $values): int
    {
        return (int) MonthlyEntry::firstOrCreate($match, $values)->wasRecentlyCreated;
    }
}
