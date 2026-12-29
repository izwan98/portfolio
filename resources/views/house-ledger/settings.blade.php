@extends('house-ledger.layout')

@section('title', 'Settings · House Ledger')

@php
    use App\Support\HouseLedger\Money;
    $opened = old('_form');
    $row = 'flex min-h-12 cursor-pointer select-none items-center justify-between gap-3';
    $card = 'mt-2 divide-y divide-ink/10 rounded-2xl bg-white px-4 shadow-sm ring-1 ring-ink/5';
@endphp

@section('content')
    <main>
        <h1 class="flex min-h-11 items-center text-lg font-semibold tracking-tight">Settings</h1>

        @if (session('status'))
            <p class="mt-1 rounded-lg bg-paid/10 px-3 py-2 text-sm text-paid" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="mt-1 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
        @endif

        <p class="mt-1 text-sm text-ink/65">Changes apply from this month on. Lines you have already ticked or edited stay as they are.</p>

        <section class="mt-6">
            <div class="flex items-baseline justify-between">
                <h2 class="font-semibold">Rooms and tenants</h2>
                <p class="text-sm tabular-nums text-ink/65">Deposits held {{ Money::rm($depositsHeld) }}</p>
            </div>

            @foreach ($rooms as $room)
                @php $living = $current->get($room->id, collect()); @endphp
                <div class="{{ $card }}">
                    <details @if ($opened === "room-{$room->id}") open @endif>
                        <summary class="{{ $row }}">
                            <span class="min-w-0"><span class="font-medium">{{ $room->name }}</span>
                                <span class="block text-xs text-ink/65">{{ $living->count() }} of {{ $room->capacity }} filled</span></span>
                            <span class="shrink-0 text-sm tabular-nums {{ $room->rent_per_person ? '' : 'text-due' }}">{{ $room->rent_per_person ? Money::rm($room->rent_per_person) : 'Set rent' }}</span>
                        </summary>
                        <form method="POST" action="{{ route('house-ledger.rooms.update', $room) }}" class="grid grid-cols-2 gap-3 pb-4 pt-1">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_form" value="room-{{ $room->id }}">
                            @include('house-ledger.partials.field', ['form' => "room-{$room->id}", 'name' => 'name', 'label' => 'Room name', 'value' => $room->name, 'attrs' => 'required', 'class' => 'col-span-2'])
                            @include('house-ledger.partials.field', ['form' => "room-{$room->id}", 'name' => 'rent_per_person', 'label' => 'Rent per person (RM)', 'type' => 'money', 'value' => Money::input($room->rent_per_person)])
                            @include('house-ledger.partials.field', ['form' => "room-{$room->id}", 'name' => 'capacity', 'label' => 'Slots', 'type' => 'number', 'value' => $room->capacity, 'attrs' => 'min="1" max="20" required'])
                            <button class="col-span-2 h-11 rounded-lg bg-ink font-medium text-white active:opacity-80">Save room</button>
                        </form>
                        @if ($living->isEmpty())
                            <form method="POST" action="{{ route('house-ledger.rooms.destroy', $room) }}" data-confirm="Delete {{ $room->name }}?" class="pb-3">
                                @csrf
                                @method('DELETE')
                                <button class="min-h-11 text-sm text-red-700 underline underline-offset-2">Delete room</button>
                            </form>
                        @endif
                    </details>

                    @foreach ($living as $tenant)
                        <details @if ($opened === "tenant-{$tenant->id}") open @endif>
                            <summary class="{{ $row }}">
                                <span class="min-w-0 truncate">{{ $tenant->name }}</span>
                                <span class="shrink-0 text-xs text-ink/65">
                                    {{ $tenant->moved_out_on ? 'Leaves '.$tenant->moved_out_on->format('j M Y') : ($tenant->contract_ends_on ? 'Until '.$tenant->contract_ends_on->format('j M Y') : 'Edit') }}
                                </span>
                            </summary>
                            @include('house-ledger.partials.tenant-form')
                        </details>
                    @endforeach

                    @if ($living->count() < $room->capacity || $living->contains(fn ($t) => $t->moved_out_on))
                        <details @if ($opened === "new-tenant-{$room->id}") open @endif>
                            <summary class="{{ $row }} text-sm text-paid">Add tenant</summary>
                            @include('house-ledger.partials.tenant-form', ['tenant' => null])
                        </details>
                    @endif
                </div>
            @endforeach

            <details class="mt-2 rounded-2xl px-4 ring-1 ring-ink/15" @if ($opened === 'new-room') open @endif>
                <summary class="{{ $row }} text-sm">Add room</summary>
                <form method="POST" action="{{ route('house-ledger.rooms.store') }}" class="grid grid-cols-2 gap-3 pb-4 pt-1">
                    @csrf
                    <input type="hidden" name="_form" value="new-room">
                    @include('house-ledger.partials.field', ['form' => 'new-room', 'name' => 'name', 'label' => 'Room name', 'value' => '', 'attrs' => 'required', 'class' => 'col-span-2'])
                    @include('house-ledger.partials.field', ['form' => 'new-room', 'name' => 'rent_per_person', 'label' => 'Rent per person (RM)', 'type' => 'money', 'value' => '', 'attrs' => 'required'])
                    @include('house-ledger.partials.field', ['form' => 'new-room', 'name' => 'capacity', 'label' => 'Slots', 'type' => 'number', 'value' => 1, 'attrs' => 'min="1" max="20" required'])
                    <button class="col-span-2 h-11 rounded-lg bg-ink font-medium text-white active:opacity-80">Add room</button>
                </form>
            </details>

            @if ($past->isNotEmpty())
                <h3 class="mt-4 text-sm font-medium">Past tenants</h3>
                <div class="{{ $card }}">
                    @foreach ($past as $tenant)
                        <details @if ($opened === "tenant-{$tenant->id}") open @endif>
                            <summary class="{{ $row }}">
                                <span class="min-w-0 truncate">{{ $tenant->name }}</span>
                                <span class="shrink-0 text-xs {{ $tenant->depositsHeld() ? 'text-due' : 'text-ink/65' }}">
                                    {{ $tenant->depositsHeld() ? 'Return '.Money::rm($tenant->depositsHeld()) : 'Left '.$tenant->moved_out_on->format('j M Y') }}
                                </span>
                            </summary>
                            @include('house-ledger.partials.tenant-form', ['room' => $tenant->room])
                        </details>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="mt-8">
            <h2 class="font-semibold">Monthly bills</h2>
            <div class="{{ $card }}">
                @foreach ($bills as $bill)
                    <details @if ($opened === "bill-{$bill->id}") open @endif>
                        <summary class="{{ $row }} {{ $bill->is_active ? '' : 'text-ink/60' }}">
                            <span class="min-w-0 truncate">{{ $bill->name }}</span>
                            <span class="shrink-0 text-sm tabular-nums">{{ $bill->is_active ? Money::rm($bill->estimated_amount) : 'Paused' }}</span>
                        </summary>
                        @include('house-ledger.partials.bill-form')
                    </details>
                @endforeach
                <details @if ($opened === 'new-bill') open @endif>
                    <summary class="{{ $row }} text-sm text-paid">Add bill</summary>
                    @include('house-ledger.partials.bill-form', ['bill' => null])
                </details>
            </div>
        </section>

        <section class="mt-8">
            <h2 class="font-semibold">House loan</h2>
            <div class="{{ $card }}">
                <details @if ($opened === 'loan') open @endif>
                    <summary class="{{ $row }}">
                        <span>{{ $loan?->starts_month ? 'From '.\Illuminate\Support\Carbon::createFromFormat('!Y-m', $loan->starts_month)->format('F Y') : 'Not started' }}</span>
                        <span class="shrink-0 text-sm tabular-nums">{{ $loan ? Money::rm($loan->monthly_payment).' a month' : 'Set up' }}</span>
                    </summary>
                    <form method="POST" action="{{ route('house-ledger.loan.update') }}" class="grid grid-cols-2 gap-3 pb-4 pt-1">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_form" value="loan">
                        @include('house-ledger.partials.field', ['form' => 'loan', 'name' => 'principal', 'label' => 'Loan amount (RM)', 'type' => 'money', 'value' => $loan ? Money::input($loan->principal) : '', 'class' => 'col-span-2'])
                        @include('house-ledger.partials.field', ['form' => 'loan', 'name' => 'annual_rate', 'label' => 'Rate (% a year)', 'type' => 'number', 'value' => $loan?->annual_rate, 'attrs' => 'step="0.001" min="0" inputmode="decimal" required'])
                        @include('house-ledger.partials.field', ['form' => 'loan', 'name' => 'term_months', 'label' => 'Term (months)', 'type' => 'number', 'value' => $loan?->term_months, 'attrs' => 'min="1" required'])
                        @include('house-ledger.partials.field', ['form' => 'loan', 'name' => 'monthly_payment', 'label' => 'Instalment (RM)', 'type' => 'money', 'value' => $loan ? Money::input($loan->monthly_payment) : '', 'hint' => 'Empty = calculate it'])
                        @include('house-ledger.partials.field', ['form' => 'loan', 'name' => 'starts_month', 'label' => 'First payment', 'type' => 'month', 'value' => $loan?->starts_month, 'attrs' => 'placeholder="2027-01"', 'hint' => 'Empty = not started'])
                        <button class="col-span-2 h-11 rounded-lg bg-ink font-medium text-white active:opacity-80">Save loan</button>
                    </form>
                </details>
            </div>
        </section>

        <section class="mt-8">
            <h2 class="font-semibold">Reminder message</h2>
            <div class="{{ $card }}">
                <form method="POST" action="{{ route('house-ledger.reminder.update') }}" class="py-4">
                    @csrf
                    @method('PUT')
                    <textarea name="reminder" rows="4" maxlength="1000" aria-label="Reminder message" aria-describedby="reminder-help"
                              class="block w-full rounded-lg border border-ink/20 bg-white p-3 text-base outline-none focus:border-ink/60">{{ old('reminder', $reminder) }}</textarea>
                    <p id="reminder-help" class="mt-1 text-xs text-ink/65">Filled in for you: {name}, {month}, {room}, {amount}. WhatsApp opens with the text ready, and you press send.</p>
                    <button class="mt-3 h-11 w-full rounded-lg bg-ink font-medium text-white active:opacity-80">Save message</button>
                </form>
            </div>
        </section>

        <form method="POST" action="{{ route('house-ledger.logout') }}" class="mt-8">
            @csrf
            <button class="h-11 w-full rounded-lg border border-ink/20 text-sm">Sign out</button>
        </form>
    </main>
@endsection
