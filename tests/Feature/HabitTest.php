<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_habits_appends_them_in_order(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('habits.store'), ['name' => '  Nail biting '])->assertRedirect(route('habits.index'));
        $this->actingAs($user)->post(route('habits.store'), ['name' => 'Sugar']);

        $this->assertSame(['Nail biting', 'Sugar'], $user->habits()->pluck('name')->all());

        $this->actingAs($user)->get(route('habits.index'))->assertOk()->assertSeeInOrder(['Nail biting', 'Sugar']);
    }

    public function test_names_are_required_and_short(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('habits.store'), ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($user)->post(route('habits.store'), ['name' => str_repeat('x', 51)])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('habits', 0);
    }

    public function test_renaming_moving_and_deleting(): void
    {
        $user = User::factory()->create();
        $a = $user->habits()->create(['name' => 'A', 'position' => 1]);
        $b = $user->habits()->create(['name' => 'B', 'position' => 2]);
        $b->days()->create(['date' => '2026-10-10', 'slipped' => false]);

        $this->actingAs($user)->put(route('habits.update', $a), ['name' => 'A2']);
        $this->actingAs($user)->post(route('habits.move', [$b, 'up']));
        $this->assertSame(['B', 'A2'], $user->habits()->pluck('name')->all());

        // Moving the top one up again does nothing.
        $this->actingAs($user)->post(route('habits.move', [$b, 'up']));
        $this->assertSame(['B', 'A2'], $user->habits()->pluck('name')->all());

        $this->actingAs($user)->delete(route('habits.destroy', $b));
        $this->assertSame(['A2'], $user->habits()->pluck('name')->all());
        $this->assertDatabaseCount('days', 0);
    }

    public function test_you_cannot_touch_someone_elses_habits(): void
    {
        $me = User::factory()->create();
        $theirs = User::factory()->create()->habits()->create(['name' => 'Theirs']);

        $this->actingAs($me)->put(route('habits.update', $theirs), ['name' => 'Mine now'])->assertNotFound();
        $this->actingAs($me)->post(route('habits.move', [$theirs, 'up']))->assertNotFound();
        $this->actingAs($me)->delete(route('habits.destroy', $theirs))->assertNotFound();

        $this->assertDatabaseHas('habits', ['id' => $theirs->id, 'name' => 'Theirs']);
    }
}
