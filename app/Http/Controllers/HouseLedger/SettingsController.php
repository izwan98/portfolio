<?php

namespace App\Http\Controllers\HouseLedger;

use App\Http\Controllers\Controller;
use App\Models\HouseLedger\Bill;
use App\Models\HouseLedger\Loan;
use App\Models\HouseLedger\Room;
use App\Models\HouseLedger\Setting;
use App\Models\HouseLedger\Tenant;
use App\Services\HouseLedger\MonthGenerator;
use App\Support\HouseLedger\Money;
use App\Support\HouseLedger\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Every save here also updates current and future months, except lines already edited or ticked. */
class SettingsController extends Controller
{
    private const MONEY = ['required', 'numeric', 'min:0', 'max:1000000'];

    private const MONTH = ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'];

    /** Agreed terms for a new tenant. */
    public const UTILITY_DEPOSIT = 15000;

    private const CONTRACT_MONTHS = 6;

    public function __construct(private readonly MonthGenerator $generator) {}

    public function show(): View
    {
        $tenants = Tenant::with('room')->orderBy('id')->get();

        return view('house-ledger.settings', [
            'rooms' => Room::orderBy('sort_order')->orderBy('id')->get(),
            'current' => $tenants->reject->hasLeft()->groupBy('room_id'),
            'past' => $tenants->filter->hasLeft()->sortByDesc('moved_out_on'),
            'depositsHeld' => $tenants->sum->depositsHeld(),
            'bills' => Bill::orderBy('sort_order')->orderBy('id')->get(),
            'loan' => Loan::first(),
            'reminder' => Setting::reminder(),
        ]);
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        Room::create($this->roomData($request) + ['sort_order' => (int) Room::max('sort_order') + 1]);

        return $this->saved('Room added.');
    }

    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        $room->update($this->roomData($request));

        return $this->saved("{$room->name} saved.");
    }

    public function destroyRoom(Room $room): RedirectResponse
    {
        if ($room->tenants()->exists()) {
            throw ValidationException::withMessages(['room' => 'This room has tenants on record, so it cannot be deleted.']);
        }

        $room->delete();

        return $this->saved("{$room->name} deleted.");
    }

    public function storeTenant(Request $request): RedirectResponse
    {
        $data = $this->tenantData($request);

        if (empty($data['contract_ends_on']) && ! empty($data['moved_in_on'])) {
            $data['contract_ends_on'] = Carbon::parse($data['moved_in_on'])->addMonthsNoOverflow(self::CONTRACT_MONTHS)->subDay();
        }

        $tenant = new Tenant($data);
        $this->checkSpace($tenant);
        $tenant->save();

        return $this->saved("{$tenant->name} added.");
    }

    public function updateTenant(Request $request, Tenant $tenant): RedirectResponse
    {
        $tenant->fill($this->tenantData($request));

        if ($tenant->isDirty(['room_id', 'moved_in_on', 'moved_out_on'])) {
            $this->checkSpace($tenant);
        }

        $tenant->save();

        return $this->saved("{$tenant->name} saved.");
    }

    /** Only for a tenant added by mistake. Someone who has paid rent gets a move-out date instead. */
    public function destroyTenant(Tenant $tenant): RedirectResponse
    {
        if ($tenant->entries()->where('status', 'paid')->exists()) {
            throw ValidationException::withMessages(['tenant' => "{$tenant->name} has paid rent on record. Set a move-out date instead."]);
        }

        $tenant->entries()->delete();
        $tenant->delete();

        return $this->saved("{$tenant->name} deleted.");
    }

    public function storeBill(Request $request): RedirectResponse
    {
        Bill::create($this->billData($request) + ['sort_order' => (int) Bill::max('sort_order') + 1]);

        return $this->saved('Bill added.');
    }

    public function updateBill(Request $request, Bill $bill): RedirectResponse
    {
        $bill->update($this->billData($request));

        return $this->saved("{$bill->name} saved.");
    }

    public function updateLoan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'principal' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'annual_rate' => ['required', 'numeric', 'min:0', 'max:30'],
            'term_months' => ['required', 'integer', 'min:1', 'max:600'],
            'monthly_payment' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'starts_month' => self::MONTH,
        ]);

        $data['principal'] = Money::toSen($data['principal']);
        $data['monthly_payment'] = filled($data['monthly_payment'] ?? null)
            ? Money::toSen($data['monthly_payment'])
            : Loan::instalment($data['principal'], (float) $data['annual_rate'], (int) $data['term_months']);

        (Loan::first() ?? new Loan)->fill($data)->save();

        return $this->saved('Loan saved.');
    }

    public function updateReminder(Request $request): RedirectResponse
    {
        $data = $request->validate(['reminder' => ['nullable', 'string', 'max:1000']]);
        Setting::updateOrCreate(['key' => Setting::REMINDER], ['value' => $data['reminder'] ?? null]);

        return redirect()->route('house-ledger.settings')->with('status', 'Reminder message saved.');
    }

    private function saved(string $message): RedirectResponse
    {
        $this->generator->applySettings();

        return redirect()->route('house-ledger.settings')->with('status', $message);
    }

    private function roomData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'rent_per_person' => self::MONEY,
        ]);
        $data['rent_per_person'] = Money::toSen($data['rent_per_person']);

        return $data;
    }

    private function billData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'estimated_amount' => self::MONEY,
            'starts_month' => self::MONTH,
        ]);
        $data['estimated_amount'] = Money::toSen($data['estimated_amount']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function tenantData(Request $request): array
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:ledger_rooms,id'],
            'name' => ['required', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (WhatsApp::number($value) === null) {
                    $fail('That phone number does not look complete.');
                }
            }],
            'moved_in_on' => ['nullable', 'date'],
            'contract_ends_on' => ['nullable', 'date', 'after_or_equal:moved_in_on'],
            'moved_out_on' => ['nullable', 'date', 'after_or_equal:moved_in_on'],
            'security_deposit' => self::MONEY,
            'utility_deposit' => self::MONEY,
            'deposits_returned_on' => ['nullable', 'date'],
        ]);
        $data['security_deposit'] = Money::toSen($data['security_deposit']);
        $data['utility_deposit'] = Money::toSen($data['utility_deposit']);

        return $data;
    }

    private function checkSpace(Tenant $tenant): void
    {
        $room = Room::findOrFail($tenant->room_id);

        $others = $room->tenants()
            ->when($tenant->exists, fn ($q) => $q->whereKeyNot($tenant->getKey()))
            ->when($tenant->moved_in_on, fn ($q, $in) => $q->where(fn ($q) => $q->whereNull('moved_out_on')->orWhereDate('moved_out_on', '>=', $in)))
            ->when($tenant->moved_out_on, fn ($q, $out) => $q->where(fn ($q) => $q->whereNull('moved_in_on')->orWhereDate('moved_in_on', '<=', $out)))
            ->count();

        if ($others >= $room->capacity) {
            throw ValidationException::withMessages([
                'room_id' => "{$room->name} is full for those dates. Set a move-out date for the current tenant or raise the number of slots.",
            ]);
        }
    }
}
