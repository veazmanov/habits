<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Works out the stats for one habit from a map of logged days.
 *
 * The headline number is "clean days in the last 30": a slip costs you one
 * day there, not all your progress. Streaks are shown too, but smaller.
 *
 * A streak is a run of consecutive green ("clean") days. A red day or an
 * unlogged (grey) day ends it. The current streak counts back from today;
 * if today hasn't been logged yet it counts back from yesterday instead,
 * so the streak doesn't look broken first thing in the morning.
 */
class StreakCalculator
{
    public const WINDOW = 30;

    /**
     * @param  array<string, string>  $statuses  ['Y-m-d' => 'clean'|'slip']
     * @return array{last_30: int, current: int, longest: int, clean_total: int, slip_total: int}
     */
    public function calculate(array $statuses, CarbonImmutable $today): array
    {
        return [
            'last_30' => $this->cleanInWindow($statuses, $today),
            'current' => $this->current($statuses, $today),
            'longest' => $this->longest($statuses),
            'clean_total' => count(array_filter($statuses, fn ($s) => $s === 'clean')),
            'slip_total' => count(array_filter($statuses, fn ($s) => $s === 'slip')),
        ];
    }

    /**
     * Clean days among the last 30 days, today included.
     *
     * @param  array<string, string>  $statuses
     */
    public function cleanInWindow(array $statuses, CarbonImmutable $today): int
    {
        $count = 0;
        $day = $today->startOfDay();

        for ($i = 0; $i < self::WINDOW; $i++) {
            if (($statuses[$day->toDateString()] ?? null) === 'clean') {
                $count++;
            }
            $day = $day->subDay();
        }

        return $count;
    }

    /**
     * @param  array<string, string>  $statuses
     */
    public function current(array $statuses, CarbonImmutable $today): int
    {
        $day = $today->startOfDay();

        if (! isset($statuses[$day->toDateString()])) {
            $day = $day->subDay();
        }

        $count = 0;
        while (($statuses[$day->toDateString()] ?? null) === 'clean') {
            $count++;
            $day = $day->subDay();
        }

        return $count;
    }

    /**
     * @param  array<string, string>  $statuses
     */
    public function longest(array $statuses): int
    {
        $dates = array_keys(array_filter($statuses, fn ($s) => $s === 'clean'));
        sort($dates);

        $longest = 0;
        $run = 0;
        $previous = null;

        foreach ($dates as $date) {
            $current = CarbonImmutable::parse($date);
            $run = ($previous !== null && $previous->addDay()->isSameDay($current)) ? $run + 1 : 1;
            $longest = max($longest, $run);
            $previous = $current;
        }

        return $longest;
    }
}
