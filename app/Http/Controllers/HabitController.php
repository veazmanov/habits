<?php

namespace App\Http\Controllers;

use App\Models\Habit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Adding, renaming, reordering and removing the habits you track.
 */
class HabitController extends Controller
{
    public function index(Request $request): View
    {
        return view('habits.index', [
            'habits' => $request->user()->habits()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $name = $this->validateName($request);
        $user = $request->user();

        $user->habits()->create([
            'name' => $name,
            'position' => ((int) $user->habits()->max('position')) + 1,
        ]);

        return redirect()->route('habits.index');
    }

    public function update(Request $request, Habit $habit): RedirectResponse
    {
        $this->authorizeOwner($request, $habit);

        $habit->update(['name' => $this->validateName($request)]);

        return redirect()->route('habits.index');
    }

    /**
     * Swaps a habit with its neighbour above or below.
     */
    public function move(Request $request, Habit $habit, string $direction): RedirectResponse
    {
        $this->authorizeOwner($request, $habit);

        $habits = $request->user()->habits()->get()->values();
        $index = $habits->search(fn (Habit $h) => $h->id === $habit->id);
        $other = $habits->get($direction === 'up' ? $index - 1 : $index + 1);

        if ($other !== null) {
            // Renumber everything first so positions are unique, then swap.
            $habits->each(fn (Habit $h, int $i) => $h->update(['position' => $i]));
            [$a, $b] = [$habit->fresh(), $other->fresh()];
            $positionA = $a->position;
            $a->update(['position' => $b->position]);
            $b->update(['position' => $positionA]);
        }

        return redirect()->route('habits.index');
    }

    public function destroy(Request $request, Habit $habit): RedirectResponse
    {
        $this->authorizeOwner($request, $habit);

        $habit->days()->delete();
        $habit->delete();

        return redirect()->route('habits.index');
    }

    private function validateName(Request $request): string
    {
        return trim($request->validate([
            'name' => ['required', 'string', 'max:50'],
        ])['name']);
    }

    private function authorizeOwner(Request $request, Habit $habit): void
    {
        abort_unless((int) $habit->user_id === (int) $request->user()->id, 404);
    }
}
