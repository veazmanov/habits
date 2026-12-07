<?php

namespace App\Http\Controllers;

use App\Models\Habit;
use App\Services\StreakCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OverviewController extends Controller
{
    public function __invoke(Request $request, StreakCalculator $streaks): View
    {
        $today = CarbonImmutable::today();

        // GitHub-style grid: one column per week (Monday on top), covering
        // the last 53 weeks so a full year always fits.
        $start = $today->startOfWeek(CarbonImmutable::MONDAY)->subWeeks(52);

        $habits = $request->user()->habits()->get()->map(function (Habit $habit) use ($today, $start, $streaks) {
            $statuses = $habit->statuses();

            $weeks = [];
            for ($weekStart = $start; $weekStart->lessThanOrEqualTo($today); $weekStart = $weekStart->addWeek()) {
                $week = [];
                for ($i = 0; $i < 7; $i++) {
                    $date = $weekStart->addDays($i);
                    $week[] = [
                        'date' => $date,
                        'status' => $date->greaterThan($today) ? 'future' : ($statuses[$date->toDateString()] ?? 'none'),
                    ];
                }
                $weeks[] = $week;
            }

            return [
                'name' => $habit->name,
                'weeks' => $weeks,
                'stats' => $streaks->calculate($statuses, $today),
            ];
        });

        return view('overview.index', [
            'habits' => $habits,
            'today' => $today,
        ]);
    }
}
