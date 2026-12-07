@extends('layouts.app')

@php
    $cellClass = fn (string $status) => match ($status) {
        'clean' => 'bg-green-500 hover:ring-2 hover:ring-green-300',
        'slip' => 'bg-red-500 hover:ring-2 hover:ring-red-300',
        'none' => 'bg-gray-200 dark:bg-gray-800 hover:ring-2 hover:ring-gray-400 dark:hover:ring-gray-600',
        default => 'bg-transparent',
    };
    $statusLabel = ['clean' => 'clean', 'slip' => 'slipped', 'none' => 'not logged'];
@endphp

@section('content')
<div class="max-w-5xl mx-auto px-6 py-10">
    <h1 class="text-2xl font-semibold mb-6">Overview</h1>

    @forelse ($habits as $habit)
        <section class="mb-10">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 mb-3">
                <h2 class="text-lg font-semibold">{{ $habit['name'] }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 tabular-nums">
                    <span class="font-semibold text-green-600 dark:text-green-500">{{ $habit['stats']['last_30'] }}</span> of the last 30 days clean
                    · {{ $habit['stats']['clean_total'] }} clean / {{ $habit['stats']['slip_total'] }} slipped in total
                    · streak {{ $habit['stats']['current'] }}, best {{ $habit['stats']['longest'] }}
                </p>
            </div>

            {{-- Year grid: columns are weeks, rows are Monday → Sunday. Scrolls
                 sideways on narrow screens, starting at the most recent week. --}}
            <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-4">
                <div class="overflow-x-auto pb-2" x-data x-init="$el.scrollLeft = $el.scrollWidth">
                    <div class="inline-flex gap-[3px]">
                        {{-- Weekday labels --}}
                        <div class="flex flex-col gap-[3px] pr-1 pt-5 text-[10px] leading-3 text-gray-400 dark:text-gray-600">
                            @foreach (['Mon', '', 'Wed', '', 'Fri', '', 'Sun'] as $weekday)
                                <span class="h-3">{{ $weekday }}</span>
                            @endforeach
                        </div>

                        @foreach ($habit['weeks'] as $i => $week)
                            <div class="flex flex-col gap-[3px]">
                                {{-- Month label above the first week that starts in a new month --}}
                                @php
                                    $first = $week[0]['date'];
                                    $showMonth = $i === 0 || $first->month !== $habit['weeks'][$i - 1][0]['date']->month;
                                @endphp
                                <span class="h-4 mb-1 text-[10px] leading-4 text-gray-400 dark:text-gray-600 whitespace-nowrap overflow-visible w-3">
                                    {{ $showMonth ? $first->format('M') : '' }}
                                </span>

                                @foreach ($week as $cell)
                                    @if ($cell['status'] === 'future')
                                        <span class="w-3 h-3"></span>
                                    @else
                                        <a
                                            href="{{ route('day.show', $cell['date']->toDateString()) }}"
                                            title="{{ $cell['date']->format('D j M Y') }}: {{ $statusLabel[$cell['status']] }}"
                                            class="block w-3 h-3 rounded-[3px] transition-shadow {{ $cellClass($cell['status']) }} {{ $cell['date']->isSameDay($today) ? 'outline outline-1 outline-offset-1 outline-gray-900 dark:outline-gray-100' : '' }}"
                                        ></a>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-end gap-3 text-xs text-gray-500 dark:text-gray-400">
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-[3px] bg-green-500"></span> Clean</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-[3px] bg-red-500"></span> Slipped</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-[3px] bg-gray-200 dark:bg-gray-800"></span> Not logged</span>
                </div>
            </div>
        </section>
    @empty
        <p class="text-gray-500 dark:text-gray-400">No habits yet. <a href="{{ route('habits.index') }}" class="underline underline-offset-2">Add one</a>.</p>
    @endforelse

    <p class="mt-4 text-xs text-gray-400 dark:text-gray-600">Tap any square to open that day and log or change it.</p>
</div>
@endsection
