@extends('house-ledger.layout')

@section('title', $date->format('F Y').' · House Ledger')

@php
    use App\Support\HouseLedger\Money;
@endphp

@section('content')
    <main id="page">
        <header class="flex items-center justify-between">
            <a href="{{ route('house-ledger.month.show', $previous) }}" aria-label="Previous month"
               class="grid size-11 place-items-center rounded-full text-xl text-ink/70 active:bg-ink/10">‹</a>
            <div class="text-center">
                <h1 class="text-lg font-semibold tracking-tight">{{ $date->format('F Y') }}</h1>
                @unless ($isCurrent)
                    <a href="{{ route('house-ledger.month.show') }}" class="text-xs text-ink/60 underline underline-offset-2">Back to this month</a>
                @endunless
            </div>
            <a href="{{ route('house-ledger.month.show', $next) }}" aria-label="Next month"
               class="grid size-11 place-items-center rounded-full text-xl text-ink/70 active:bg-ink/10">›</a>
        </header>

        @if (session('status'))
            <p class="mt-3 rounded-lg bg-paid/10 px-3 py-2 text-sm text-paid" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
        @endif

        @if (! $exists)
            <section class="mt-10 text-center">
                <p class="text-ink/70">No checklist for {{ $date->format('F Y') }} yet.</p>
                <form method="POST" action="{{ route('house-ledger.month.store', $month) }}" class="mt-4">
                    @csrf
                    <button class="h-12 rounded-xl bg-ink px-6 font-semibold text-white active:opacity-80">Create month</button>
                </form>
            </section>
        @else
            @if ($earlier->isNotEmpty())
                <details class="mt-3 rounded-2xl bg-amber-50 px-4 text-sm ring-1 ring-due/20">
                    <summary class="flex min-h-11 cursor-pointer items-center justify-between gap-3 text-due">
                        <span class="font-medium">Still open from earlier months ({{ $earlier->count() }})</span>
                        <span class="shrink-0 tabular-nums">{{ Money::rm($earlier->sum(fn ($line) => $line->outstanding())) }}</span>
                    </summary>
                    <ul class="pb-2">
                        @foreach ($earlier as $line)
                            <li>
                                <a href="{{ route('house-ledger.month.show', $line->month) }}" class="flex min-h-11 items-center justify-between gap-3 border-t border-due/15">
                                    <span class="min-w-0 truncate">{{ $line->label ?? 'House loan' }}, {{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $line->month)->format('M Y') }}</span>
                                    <span class="shrink-0 tabular-nums">{{ Money::rm($line->outstanding()) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            @foreach ($endingContracts as $tenant)
                <p class="mt-3 rounded-2xl bg-white px-4 py-3 text-sm ring-1 ring-ink/10">
                    {{ $tenant->name }}'s contract {{ $tenant->contract_ends_on->lt(today()) ? 'ended' : 'ends' }} {{ $tenant->contract_ends_on->format('j M Y') }}.
                    <a href="{{ route('house-ledger.settings') }}" class="underline underline-offset-2">Update in Settings</a>
                </p>
            @endforeach

            {{-- Summary --}}
            <section class="mt-3 rounded-2xl bg-ink p-4 text-white" aria-label="Summary">
                <div class="flex items-baseline justify-between">
                    <h2 class="text-xs font-medium uppercase tracking-wider text-white/60">Rent collected</h2>
                    <p class="text-xs text-white/60">{{ $summary->rentPaidCount }} of {{ $summary->rentCount }} paid</p>
                </div>
                <p class="mt-1 tabular-nums">
                    <span class="text-3xl font-semibold">{{ Money::rm($summary->rentCollected) }}</span>
                    <span class="text-sm text-white/60">of {{ Money::rm($summary->rentExpected) }}</span>
                </p>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/15" role="presentation">
                    <div class="h-full rounded-full bg-emerald-400" style="width: {{ $summary->rentPercent() }}%"></div>
                </div>

                <dl class="mt-4 grid grid-cols-3 gap-2 border-t border-white/15 pt-3 text-sm tabular-nums">
                    <div>
                        <dt class="text-xs text-white/60">Bills to pay</dt>
                        <dd class="font-medium">{{ Money::rm($summary->billsToPay) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-white/60">Loan to pay</dt>
                        <dd class="font-medium">{{ $loan ? Money::rm($summary->loanToPay) : 'Not started' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-white/60">Still to pay</dt>
                        <dd class="font-semibold {{ $summary->toPay() > 0 ? 'text-amber-300' : 'text-emerald-300' }}">{{ Money::rm($summary->toPay()) }}</dd>
                    </div>
                </dl>

                <div class="mt-3 flex items-baseline justify-between gap-3 border-t border-white/15 pt-3">
                    <div>
                        <p class="text-sm">{{ $summary->topUpProjected() > 0 ? 'My top-up this month' : 'Left over this month' }}</p>
                        <p class="text-xs text-white/60">
                            {{ $summary->rentPaidCount < $summary->rentCount ? 'Once the remaining rent comes in' : 'All rent is in' }}
                        </p>
                    </div>
                    <p class="shrink-0 text-xl font-semibold tabular-nums">{{ Money::rm(abs($summary->topUpProjected())) }}</p>
                </div>
            </section>

            {{-- Rent --}}
            <section class="mt-6">
                <h2 class="px-1 text-xs font-semibold uppercase tracking-wider text-ink/60">Rent</h2>
                <ul class="mt-2 rounded-2xl bg-white shadow-sm ring-1 ring-ink/5">
                    @forelse ($rent as $entry)
                        @include('house-ledger.partials.line', [
                            'line' => $entry,
                            'action' => route('house-ledger.entries.update', $entry),
                            'title' => $entry->label,
                            'detail' => $entry->room?->name ?? 'Rent',
                            'owed' => $entry->isPaid() ? $entry->outstanding() : 0,
                            'remind' => \App\Support\HouseLedger\WhatsApp::reminderLink($entry, $reminder),
                        ])
                    @empty
                        <li class="px-3 py-4 text-sm text-ink/60">No tenants this month.</li>
                    @endforelse
                </ul>

                @if ($vacancies->isNotEmpty())
                    <p class="mt-2 px-1 text-xs text-ink/60">
                        Empty:
                        @foreach ($vacancies as $vacancy)
                            {{ $vacancy->label }} ({{ $vacancy->slots }} {{ Str::plural('slot', $vacancy->slots) }}){{ $loop->last ? '' : ', ' }}
                        @endforeach
                    </p>
                @endif
            </section>

            {{-- Bills --}}
            <section class="mt-6">
                <h2 class="px-1 text-xs font-semibold uppercase tracking-wider text-ink/60">Bills</h2>
                <ul class="mt-2 rounded-2xl bg-white shadow-sm ring-1 ring-ink/5">
                    @forelse ($bills as $entry)
                        @include('house-ledger.partials.line', [
                            'line' => $entry,
                            'action' => route('house-ledger.entries.update', $entry),
                            'title' => $entry->label,
                            'detail' => 'Estimate '.Money::rm($entry->expected_amount),
                        ])
                    @empty
                        <li class="px-3 py-4 text-sm text-ink/60">No bills this month.</li>
                    @endforelse
                </ul>
            </section>

            {{-- Loan --}}
            <section class="mt-6">
                <h2 class="px-1 text-xs font-semibold uppercase tracking-wider text-ink/60">House loan</h2>
                <ul class="mt-2 rounded-2xl bg-white shadow-sm ring-1 ring-ink/5">
                    @if ($loan)
                        @include('house-ledger.partials.line', [
                            'line' => $loan,
                            'action' => route('house-ledger.loan-payments.update', $loan),
                            'title' => 'Monthly instalment',
                            'detail' => 'Due this month',
                        ])
                    @else
                        <li class="px-3 py-4 text-sm text-ink/60">Repayments have not started yet.</li>
                    @endif
                </ul>
            </section>

            <form method="POST" action="{{ route('house-ledger.month.store', $month) }}" class="mt-8 text-center">
                @csrf
                <button class="text-xs text-ink/60 underline underline-offset-2">Add missing tenants or bills to this month</button>
            </form>
        @endif
    </main>
@endsection
