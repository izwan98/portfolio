@extends('house-ledger.layout')

@section('title', $year.' review · House Ledger')

@php
    use App\Support\HouseLedger\Money;
    $net = $review->total('net');
    $peak = $review->peak();
    $progress = $review->loanProgress();
    $card = 'mt-2 divide-y divide-ink/10 rounded-2xl bg-white px-4 shadow-sm ring-1 ring-ink/5';
@endphp

@section('content')
    <main>
        <header class="flex items-center justify-between">
            <a href="{{ route('house-ledger.review', $year - 1) }}" aria-label="Previous year" class="grid size-11 place-items-center rounded-full text-xl text-ink/70 active:bg-ink/10">‹</a>
            <h1 class="text-lg font-semibold tracking-tight">{{ $year }} review</h1>
            <a href="{{ route('house-ledger.review', $year + 1) }}" aria-label="Next year" class="grid size-11 place-items-center rounded-full text-xl text-ink/70 active:bg-ink/10">›</a>
        </header>

        <section class="mt-3 rounded-2xl bg-ink p-4 text-white" aria-label="Year total">
            <p class="text-sm">{{ $net < 0 ? 'I topped up' : 'Left over' }}</p>
            <p class="text-3xl font-semibold tabular-nums">{{ Money::rm(abs($net)) }}</p>
            <dl class="mt-4 grid grid-cols-3 gap-2 border-t border-white/15 pt-3 text-sm tabular-nums">
                @foreach (['Rent in' => 'in', 'Bills paid' => 'bills', 'Loan paid' => 'loan'] as $label => $key)
                    <div>
                        <dt class="text-xs text-white/65">{{ $label }}</dt>
                        <dd class="font-medium">{{ Money::rm($review->total($key)) }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-3 text-xs text-white/65">Counts only money received or paid. Deposits are left out.</p>
        </section>

        <section class="mt-6">
            <div class="flex items-baseline justify-between">
                <h2 class="font-semibold">By month</h2>
                <p class="flex gap-3 text-xs text-ink/65">
                    <span><span class="mr-1 inline-block size-2 rounded-sm bg-paid"></span>Rent in</span>
                    <span><span class="mr-1 inline-block size-2 rounded-sm bg-due"></span>Paid out</span>
                </p>
            </div>
            <ul class="{{ $card }}">
                @foreach ($review->months as $m)
                    <li>
                        <a href="{{ route('house-ledger.month.show', $m['month']) }}" class="grid min-h-12 grid-cols-[2.25rem_1fr_6.5rem] items-center gap-3 py-2">
                            <span class="text-sm font-medium {{ $m['exists'] ? '' : 'text-ink/60' }}">{{ $m['date']->format('M') }}</span>
                            @if ($m['exists'])
                                <span class="space-y-1">
                                    <span class="block h-1.5 rounded-full bg-paid" style="width: {{ round($m['in'] / $peak * 100, 1) }}%"><span class="sr-only">Rent in {{ Money::rm($m['in']) }}</span></span>
                                    <span class="block h-1.5 rounded-full bg-due" style="width: {{ round($m['out'] / $peak * 100, 1) }}%"><span class="sr-only">Paid out {{ Money::rm($m['out']) }}</span></span>
                                </span>
                                <span class="text-right text-sm tabular-nums">
                                    {{ Money::rm($m['net']) }}
                                    @if ($m['open'] > 0)
                                        <span class="block text-xs text-due">{{ Money::rm($m['open']) }} open</span>
                                    @endif
                                </span>
                            @else
                                <span class="col-span-2 text-sm text-ink/60">Not created</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        @if ($review->bills()->isNotEmpty())
            <section class="mt-6">
                <h2 class="font-semibold">Bills paid</h2>
                <ul class="{{ $card }}">
                    @foreach ($review->bills() as $name => $bill)
                        <li class="flex min-h-12 items-center justify-between gap-3 py-2">
                            <span class="min-w-0"><span class="block truncate">{{ $name }}</span>
                                <span class="block text-xs text-ink/65">Average {{ Money::rm($bill['average']) }}, estimate {{ Money::rm($bill['estimate']) }}</span></span>
                            <span class="shrink-0 text-sm tabular-nums">{{ Money::rm($bill['total']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($review->vacancies()->isNotEmpty())
            <section class="mt-6">
                <h2 class="font-semibold">Empty slots so far</h2>
                <ul class="{{ $card }}">
                    @foreach ($review->vacancies() as $name => $vacancy)
                        <li class="flex min-h-12 items-center justify-between gap-3 py-2">
                            <span class="min-w-0"><span class="block truncate">{{ $name }}</span>
                                <span class="block text-xs text-ink/65">{{ $vacancy['slots'] }} empty {{ Str::plural('slot-month', $vacancy['slots']) }}</span></span>
                            <span class="shrink-0 text-sm tabular-nums">{{ $vacancy['lost'] ? Money::rm($vacancy['lost']).' missed' : 'No rent set' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($progress)
            <p class="mt-6 text-sm text-ink/70">House loan: {{ $progress['made'] }} of {{ $progress['term'] }} payments made.</p>
        @endif

        <a href="{{ route('house-ledger.review.export', $year) }}" class="mt-4 grid h-11 place-items-center rounded-lg border border-ink/20 text-sm">Download {{ $year }} as CSV</a>
    </main>
@endsection
