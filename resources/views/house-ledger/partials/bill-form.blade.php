{{-- Add or edit a recurring bill. $bill (null when adding) --}}
@php
    $form = $bill ? "bill-{$bill->id}" : 'new-bill';
    $active = old('_form') === $form ? (bool) old('is_active') : ($bill?->is_active ?? true);
@endphp
<form method="POST" action="{{ $bill ? route('house-ledger.bills.update', $bill) : route('house-ledger.bills.store') }}" class="grid grid-cols-2 gap-3 pb-4 pt-1">
    @csrf
    @if ($bill) @method('PUT') @endif
    <input type="hidden" name="_form" value="{{ $form }}">
    @include('house-ledger.partials.field', ['name' => 'name', 'label' => 'Name', 'value' => $bill?->name, 'attrs' => 'required maxlength="60"', 'class' => 'col-span-2'])
    @include('house-ledger.partials.field', ['name' => 'estimated_amount', 'label' => 'Estimate (RM)', 'type' => 'money', 'value' => $bill ? \App\Support\HouseLedger\Money::input($bill->estimated_amount) : '', 'attrs' => 'required'])
    @include('house-ledger.partials.field', ['name' => 'starts_month', 'label' => 'From month', 'type' => 'month', 'value' => $bill ? $bill->starts_month : now()->format('Y-m'), 'attrs' => 'placeholder="2027-01"'])
    <label class="col-span-2 flex min-h-11 items-center gap-3 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked($active) class="size-5 accent-ink"> Add this bill every month
    </label>
    <button class="col-span-2 h-11 rounded-lg bg-ink font-medium text-white active:opacity-80">{{ $bill ? 'Save bill' : 'Add bill' }}</button>
</form>
