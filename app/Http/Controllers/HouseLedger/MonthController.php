<?php

namespace App\Http\Controllers\HouseLedger;

use App\Http\Controllers\Controller;
use App\Models\HouseLedger\LoanPayment;
use App\Models\HouseLedger\MonthlyEntry;
use App\Models\HouseLedger\Setting;
use App\Models\HouseLedger\Tenant;
use App\Services\HouseLedger\MonthGenerator;
use App\Services\HouseLedger\MonthSummary;
use App\Support\HouseLedger\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MonthController extends Controller
{
    public function show(?string $month = null): View
    {
        $month ??= $this->defaultMonth();
        $date = Carbon::createFromFormat('!Y-m', $month);

        $entries = MonthlyEntry::with(['room', 'tenant'])->where('month', $month)->orderBy('id')->get()->groupBy('kind');
        $rent = $entries->get(MonthlyEntry::RENT, collect());
        $bills = $entries->get(MonthlyEntry::BILL, collect());
        $loan = LoanPayment::where('month', $month)->first();

        return view('house-ledger.month', [
            'month' => $month,
            'date' => $date,
            'previous' => $date->copy()->subMonth()->format('Y-m'),
            'next' => $date->copy()->addMonth()->format('Y-m'),
            'isCurrent' => $month === $this->defaultMonth(),
            'exists' => $entries->isNotEmpty() || $loan !== null,
            'rent' => $rent,
            'bills' => $bills,
            'vacancies' => $entries->get(MonthlyEntry::VACANCY, collect()),
            'loan' => $loan,
            'reminder' => Setting::reminder(),
            'earlier' => $this->openBefore($month),
            'endingContracts' => $month === now()->format('Y-m') ? $this->endingContracts() : collect(),
            'summary' => new MonthSummary($rent, $bills, $loan),
        ]);
    }

    /** This month, or the first month in the ledger when it has not started yet. */
    private function defaultMonth(): string
    {
        $current = now()->format('Y-m');
        $first = MonthlyEntry::min('month');

        return max($current, $first ?? $current);
    }

    /** Lines from earlier months that still need something, oldest first. */
    private function openBefore(string $month): Collection
    {
        $entries = MonthlyEntry::open()->where('month', '<', $month)->get()->toBase();
        $loans = LoanPayment::where('status', 'unpaid')->where('amount', '>', 0)->where('month', '<', $month)->get()->toBase();

        return $entries->concat($loans)->sortBy('month')->values();
    }

    private function endingContracts(): Collection
    {
        return Tenant::whereNotNull('contract_ends_on')
            ->whereDate('contract_ends_on', '<=', today()->addDays(45))
            ->where(fn ($q) => $q->whereNull('moved_out_on')->orWhereDate('moved_out_on', '>=', today()))
            ->orderBy('contract_ends_on')
            ->get();
    }

    /** "Create month" button. Also used to pull in tenants or bills added after the month was made. */
    public function store(string $month, MonthGenerator $generator): RedirectResponse
    {
        $added = $generator->generate($month);

        return redirect()->route('house-ledger.month.show', $month)
            ->with('status', $added > 0 ? "Added {$added} lines." : 'Nothing new to add.');
    }

    public function updateEntry(Request $request, MonthlyEntry $entry): RedirectResponse
    {
        abort_if($entry->kind === MonthlyEntry::VACANCY, 404);

        return $this->updateLine($request, $entry);
    }

    public function updateLoanPayment(Request $request, LoanPayment $payment): RedirectResponse
    {
        return $this->updateLine($request, $payment);
    }

    /** One form per line: amount, note, paid date, plus the Paid button (name="paid", value 1 or 0). */
    private function updateLine(Request $request, Model $line): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['sometimes', 'required', 'numeric', 'min:0', 'max:1000000'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
            'paid_on' => ['sometimes', 'nullable', 'date'],
            'paid' => ['sometimes', 'boolean'],
            'accept_short' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('amount', $data)) {
            $line->amount = Money::toSen($data['amount']);
        }

        if (array_key_exists('note', $data)) {
            $line->note = $data['note'];
        }

        if (array_key_exists('paid', $data)) {
            $data['paid']
                ? $line->markPaid(empty($data['paid_on']) ? null : Carbon::parse($data['paid_on']))
                : $line->markUnpaid();
        } elseif ($line->isPaid() && ! empty($data['paid_on'])) {
            $line->paid_on = $data['paid_on'];
        }

        // Rent paid short and agreed: stop treating the difference as owed.
        if (! empty($data['accept_short']) && $line->isPaid()) {
            $line->expected_amount = $line->amount;
        }

        $line->save();

        return redirect()->route('house-ledger.month.show', $line->month);
    }
}
