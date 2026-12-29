{{--
    One checklist line (rent, bill or loan).
    $line    MonthlyEntry or LoanPayment
    $action  URL the form patches
    $title   main label
    $detail  small text under the label
    $owed    rent only: amount still owed on a line marked paid
    $remind  rent only: WhatsApp link, or null
--}}
@php
    $paid = $line->isPaid();
    $owed ??= 0;
    $remind ??= null;
    $changed = $line->amount !== $line->expected_amount;
@endphp

<li class="border-t border-ink/10 first:border-t-0">
    <form method="POST" action="{{ $action }}" data-live class="px-3 py-2.5 aria-busy:opacity-60">
        @csrf
        @method('PATCH')

        {{-- First submit button in the form, so Enter in a field saves instead of toggling Paid. --}}
        <button type="submit" data-save class="sr-only" tabindex="-1" aria-hidden="true">Save</button>

        <div class="flex items-center gap-3">
            <button type="submit" name="paid" value="{{ $paid ? 0 : 1 }}"
                    aria-pressed="{{ $paid ? 'true' : 'false' }}"
                    aria-label="{{ $paid ? 'Mark '.$title.' as not paid' : 'Mark '.$title.' as paid' }}"
                    @class([
                        'grid size-11 shrink-0 place-items-center rounded-full border-2 transition-colors',
                        'border-paid bg-paid text-white' => $paid,
                        'border-ink/25 bg-white text-transparent' => ! $paid,
                    ])>
                <svg viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 10.5l3.5 3.5 7.5-8"/></svg>
            </button>

            <div class="min-w-0 flex-1">
                <p class="truncate font-medium">{{ $title }}</p>
                <p class="text-xs {{ $owed > 0 ? 'text-due' : ($paid ? 'text-paid' : 'text-ink/60') }}">
                    @if ($paid)
                        Paid {{ $line->paid_on?->format('j M') }}
                    @else
                        {{ $detail }}
                    @endif
                    @if ($owed > 0)
                        · {{ \App\Support\HouseLedger\Money::rm($owed) }} short
                    @elseif ($changed && ($paid || ! str_starts_with($detail, 'Estimate')))
                        · was {{ \App\Support\HouseLedger\Money::rm($line->expected_amount) }}
                    @endif
                </p>
            </div>

            <label class="flex h-11 w-28 shrink-0 items-center rounded-lg border border-ink/15 bg-white px-2 focus-within:border-ink/50">
                <span class="text-xs text-ink/60">RM</span>
                <span class="sr-only">Amount for {{ $title }}</span>
                <input type="number" name="amount" value="{{ \App\Support\HouseLedger\Money::input($line->amount) }}"
                       step="0.01" min="0" inputmode="decimal" data-autosave
                       class="w-full bg-transparent text-right text-base tabular-nums outline-none">
            </label>
        </div>

        @if ($remind)
            <a href="{{ $remind }}" target="_blank" rel="noopener"
               class="ml-14 inline-flex min-h-11 items-center text-sm font-medium text-paid underline underline-offset-2">Remind on WhatsApp</a>
        @endif

        <details class="pl-14" @if ($line->note) open @endif>
            <summary class="cursor-pointer py-2 text-xs text-ink/60 select-none">
                {{ $line->note ? 'Note' : 'Add note'.($paid ? ' or change date' : '') }}
            </summary>
            <div class="mt-1 flex flex-wrap gap-2 pb-1">
                <input type="text" name="note" value="{{ $line->note }}" maxlength="255" placeholder="Note"
                       aria-label="Note for {{ $title }}"
                       class="h-10 min-w-0 flex-1 basis-40 rounded-lg border border-ink/15 bg-white px-2 text-sm outline-none focus:border-ink/50">
                @if ($paid)
                    <input type="date" name="paid_on" value="{{ $line->paid_on?->format('Y-m-d') }}"
                           aria-label="Date {{ $title }} was paid"
                           class="h-10 rounded-lg border border-ink/15 bg-white px-2 text-sm outline-none focus:border-ink/50">
                @endif
                <button type="submit" class="h-10 rounded-lg bg-ink px-3 text-sm font-medium text-white">Save</button>
                @if ($owed > 0)
                    <button type="submit" name="accept_short" value="1" class="h-10 rounded-lg border border-ink/20 px-3 text-sm">Accept as full rent</button>
                @endif
            </div>
        </details>
    </form>
</li>
