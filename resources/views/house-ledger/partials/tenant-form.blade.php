{{-- Add or edit a tenant. $tenant (null when adding), $room, $rooms --}}
@php
    use App\Support\HouseLedger\Money;
    $form = $tenant ? "tenant-{$tenant->id}" : "new-tenant-{$room->id}";
    $date = fn ($value) => $value?->format('Y-m-d');
@endphp
<form method="POST" action="{{ $tenant ? route('house-ledger.tenants.update', $tenant) : route('house-ledger.tenants.store') }}" class="grid grid-cols-2 gap-3 pb-4 pt-1">
    @csrf
    @if ($tenant) @method('PUT') @endif
    <input type="hidden" name="_form" value="{{ $form }}">

    @include('house-ledger.partials.field', ['name' => 'name', 'label' => 'Name', 'value' => $tenant?->name, 'attrs' => 'required maxlength="60"', 'class' => 'col-span-2'])
    @include('house-ledger.partials.field', ['name' => 'phone', 'label' => 'WhatsApp number', 'type' => 'tel', 'value' => $tenant?->phone, 'class' => 'col-span-2', 'hint' => 'Needed for the reminder link on the Month page.'])

    @if ($tenant)
        <label class="col-span-2 block">
            <span class="text-sm">Room</span>
            <select name="room_id" class="mt-1 block h-11 w-full rounded-lg border border-ink/20 bg-white px-3 text-base">
                @foreach ($rooms as $option)
                    <option value="{{ $option->id }}" @selected((int) (old('_form') === $form ? old('room_id') : $tenant->room_id) === $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </label>
    @else
        <input type="hidden" name="room_id" value="{{ $room->id }}">
    @endif

    @include('house-ledger.partials.field', ['name' => 'moved_in_on', 'label' => 'Moved in', 'type' => 'date', 'value' => $tenant ? $date($tenant->moved_in_on) : today()->format('Y-m-d')])
    @include('house-ledger.partials.field', ['name' => 'contract_ends_on', 'label' => 'Contract ends', 'type' => 'date', 'value' => $date($tenant?->contract_ends_on), 'hint' => $tenant ? null : 'Empty = 6 months'])
    @include('house-ledger.partials.field', ['name' => 'security_deposit', 'label' => 'Security deposit (RM)', 'type' => 'money', 'value' => Money::input($tenant ? $tenant->security_deposit : $room->rent_per_person)])
    @include('house-ledger.partials.field', ['name' => 'utility_deposit', 'label' => 'Utility deposit (RM)', 'type' => 'money', 'value' => Money::input($tenant ? $tenant->utility_deposit : \App\Http\Controllers\HouseLedger\SettingsController::UTILITY_DEPOSIT)])

    @if ($tenant)
        @include('house-ledger.partials.field', ['name' => 'moved_out_on', 'label' => 'Moved out', 'type' => 'date', 'value' => $date($tenant->moved_out_on)])
        @include('house-ledger.partials.field', ['name' => 'deposits_returned_on', 'label' => 'Deposits returned', 'type' => 'date', 'value' => $date($tenant->deposits_returned_on)])
    @endif

    <button class="col-span-2 h-11 rounded-lg bg-ink font-medium text-white active:opacity-80">{{ $tenant ? 'Save tenant' : 'Add tenant' }}</button>
</form>
@if ($tenant)
    <form method="POST" action="{{ route('house-ledger.tenants.destroy', $tenant) }}" data-confirm="Delete {{ $tenant->name }} and their unpaid rent lines?" class="pb-3">
        @csrf
        @method('DELETE')
        <button class="min-h-11 text-sm text-red-700 underline underline-offset-2">Delete, added by mistake</button>
    </form>
@endif
