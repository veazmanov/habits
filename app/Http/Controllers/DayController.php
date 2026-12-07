<?php

namespace App\Http\Controllers;

use App\Models\Habit;
use App\Services\StreakCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DayController extends Controller
{
    public function __construct(private StreakCalculator $streaks)
    {
    }

    /**
     * The daily view — one circle per habit for one date. Defaults to today.
     */
    public function show(Request $request, ?string $date = null): View|RedirectResponse
    {
        $today = CarbonImmutable::today();
        $day = $date === null ? $today : $this->parseDate($date);

        if ($day->greaterThan($today)) {
            return redirect()->route('day.show');
        }

        $habits = $request->user()->habits()->get()->map(function (Habit $habit) use ($day, $today) {
            $statuses = $habit->statuses();

            return [
                'id' => $habit->id,
                'name' => $habit->name,
                'status' => $statuses[$day->toDateString()] ?? 'none',
                'url' => route('day.update', [$habit, $day->toDateString()]),
                'stats' => $this->streaks->calculate($statuses, $today),
            ];
        });

        return view('days.show', [
            'day' => $day,
            'today' => $today,
            'habits' => $habits,
            'previous' => $day->subDay(),
            'next' => $day->addDay()->greaterThan($today) ? null : $day->addDay(),
        ]);
    }

    /**
     * Sets one habit's day to clean / slip, or clears it back to unlogged.
     * Called by fetch() from the daily view; answers with fresh stats.
     */
    public function update(Request $request, Habit $habit, string $date): JsonResponse|RedirectResponse
    {
        abort_unless((int) $habit->user_id === (int) $request->user()->id, 404);

        $day = $this->parseDate($date);
        $today = CarbonImmutable::today();

        abort_if($day->greaterThan($today), 422, "You can't log a day that hasn't happened yet.");

        $status = $request->validate([
            'status' => ['required', 'in:clean,slip,none'],
        ])['status'];

        if ($status === 'none') {
            $habit->days()->where('date', $day->toDateString())->delete();
        } else {
            $habit->days()->updateOrCreate(
                ['date' => $day->toDateString()],
                ['slipped' => $status === 'slip'],
            );
        }

        if (! $request->expectsJson()) {
            return redirect()->route('day.show', $day->toDateString());
        }

        return response()->json([
            'date' => $day->toDateString(),
            'status' => $status,
            'stats' => $this->streaks->calculate($habit->statuses(), $today),
        ]);
    }

    private function parseDate(string $date): CarbonImmutable
    {
        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        } catch (\Throwable) {
            abort(404);
        }

        abort_if($parsed === false || $parsed->toDateString() !== $date, 404);

        return $parsed;
    }
}
