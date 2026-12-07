@extends('layouts.app')

@php
    $label = match (true) {
        $day->isSameDay($today) => 'Today',
        $day->isSameDay($today->subDay()) => 'Yesterday',
        default => $day->translatedFormat('l'),
    };
@endphp

@section('content')
<div
    class="max-w-md mx-auto px-6 py-10 select-none"
    x-data="{ prevUrl: @js(route('day.show', $previous->toDateString())), nextUrl: @js($next ? route('day.show', $next->toDateString()) : null) }"
    @keydown.window.left="window.location = prevUrl"
    @keydown.window.right="nextUrl && (window.location = nextUrl)"
>
    {{-- Date header with previous / next arrows --}}
    <div class="flex items-center justify-between mb-10">
        <a href="{{ route('day.show', $previous->toDateString()) }}"
           class="p-2 -ml-2 rounded-full text-gray-400 hover:text-gray-900 hover:bg-gray-100 dark:hover:text-gray-100 dark:hover:bg-gray-800 transition-colors"
           aria-label="Previous day">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 0 1-.02 1.06L8.832 10l3.938 3.71a.75.75 0 1 1-1.04 1.08l-4.5-4.25a.75.75 0 0 1 0-1.08l4.5-4.25a.75.75 0 0 1 1.06.02Z" clip-rule="evenodd"/></svg>
        </a>

        <div class="text-center">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $label }}</p>
            <h1 class="text-xl font-semibold tracking-tight">{{ $day->format('j F Y') }}</h1>
            @unless ($day->isSameDay($today))
                <a href="{{ route('day.show') }}" class="text-xs text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">Back to today</a>
            @endunless
        </div>

        @if ($next)
            <a href="{{ route('day.show', $next->toDateString()) }}"
               class="p-2 -mr-2 rounded-full text-gray-400 hover:text-gray-900 hover:bg-gray-100 dark:hover:text-gray-100 dark:hover:bg-gray-800 transition-colors"
               aria-label="Next day">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd"/></svg>
            </a>
        @else
            <span class="w-9"></span>
        @endif
    </div>

    @if ($habits->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-700 p-8 text-center">
            <p class="text-gray-500 dark:text-gray-400">You're not tracking any habits yet.</p>
            <a href="{{ route('habits.index') }}" class="mt-3 inline-block text-sm font-medium underline underline-offset-2">Add your first habit →</a>
        </div>
    @else
        {{-- One row per habit: tap = clean (green), double tap = slipped (red) --}}
        <div class="space-y-4">
            @foreach ($habits as $habit)
                <div
                    class="flex items-center gap-5 rounded-2xl border border-gray-200 dark:border-gray-800 p-4"
                    x-data="habitDay(@js($habit))"
                >
                    <button
                        type="button"
                        @click="tap()"
                        class="shrink-0 w-24 h-24 rounded-full flex items-center justify-center text-center text-sm font-semibold transition-all duration-200 active:scale-95 focus:outline-none focus-visible:ring-4 focus-visible:ring-offset-2 focus-visible:ring-gray-900 dark:focus-visible:ring-gray-100 dark:focus-visible:ring-offset-gray-950"
                        style="touch-action: manipulation; -webkit-tap-highlight-color: transparent;"
                        :class="{
                            'bg-green-500 text-white shadow-lg shadow-green-500/30': status === 'clean',
                            'bg-red-500 text-white shadow-lg shadow-red-500/30': status === 'slip',
                            'bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500': status === 'none',
                        }"
                        :aria-label="name + ': ' + labels[status] + '. Tap for clean, double tap for slipped.'"
                        x-text="labels[status]"
                    ></button>

                    <div class="min-w-0 flex-1">
                        <p class="font-semibold truncate" x-text="name"></p>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300 tabular-nums">
                            <span class="text-lg font-semibold text-green-600 dark:text-green-500" x-text="stats.last_30"></span>
                            of the last 30 days clean
                        </p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 tabular-nums">
                            Streak <span x-text="stats.current"></span>
                            · best <span x-text="stats.longest"></span>
                        </p>
                        <button
                            type="button"
                            x-show="status !== 'none'"
                            x-cloak
                            @click="save('none')"
                            class="mt-1 text-xs text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 underline underline-offset-2"
                        >Clear</button>
                        <p x-show="error" x-cloak x-text="error" class="mt-1 text-xs text-red-600"></p>
                    </div>
                </div>
            @endforeach
        </div>

        <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-600">
            Tap: <span class="text-green-600 dark:text-green-500 font-medium">clean</span>
            · Double tap: <span class="text-red-600 dark:text-red-500 font-medium">slipped</span>
        </p>

        <div class="mt-6 text-center">
            <a href="{{ route('overview') }}" class="text-sm text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">
                See the whole year →
            </a>
        </div>
    @endif
</div>

<script>
    // Alpine component for one habit on the daily view. A single tap waits
    // briefly to see whether a second tap follows: one tap saves "clean",
    // two save "slip". The circle updates immediately and rolls back if the
    // save fails.
    window.habitDay = function ({ name, status, url, stats }) {
        return {
            name,
            status,
            url,
            stats,
            error: '',
            taps: 0,
            tapTimer: null,
            labels: { clean: 'Clean', slip: 'Slipped', none: 'Not logged' },

            tap() {
                this.taps++;
                if (this.taps === 1) {
                    this.tapTimer = setTimeout(() => {
                        this.taps = 0;
                        this.save('clean');
                    }, 280);
                } else {
                    clearTimeout(this.tapTimer);
                    this.taps = 0;
                    this.save('slip');
                }
            },

            async save(next) {
                const previous = this.status;
                this.status = next;
                this.error = '';
                try {
                    const response = await fetch(this.url, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ status: next }),
                    });
                    if (!response.ok) throw new Error(response.status);
                    const data = await response.json();
                    this.stats = data.stats;
                } catch (e) {
                    this.status = previous;
                    this.error = "Couldn't save — check your connection and try again.";
                }
            },
        };
    };
</script>
@endsection
