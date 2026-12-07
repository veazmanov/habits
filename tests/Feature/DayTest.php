<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-10 12:00:00');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('day.show'))->assertRedirect(route('login'));
        $this->get(route('habits.index'))->assertRedirect(route('login'));
    }

    public function test_home_redirects_to_today_when_logged_in(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('day.show'));
    }

    public function test_today_lists_every_habit(): void
    {
        $user = User::factory()->create();
        $user->habits()->create(['name' => 'Nail biting', 'position' => 1]);
        $user->habits()->create(['name' => 'Sugar', 'position' => 2]);

        $this->actingAs($user)
            ->get(route('day.show'))
            ->assertOk()
            ->assertSee('Today')
            ->assertSee('10 October 2026')
            ->assertSeeInOrder(['Nail biting', 'Sugar']);
    }

    public function test_with_no_habits_the_day_view_points_to_the_habits_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('day.show'))
            ->assertOk()
            ->assertSee('Add your first habit');
    }

    public function test_logging_clean_days_and_a_slip(): void
    {
        $user = User::factory()->create();
        $habit = $user->habits()->create(['name' => 'Sugar']);

        $this->actingAs($user)
            ->putJson(route('day.update', [$habit, '2026-10-09']), ['status' => 'clean'])
            ->assertOk()
            ->assertJsonPath('status', 'clean');

        $this->actingAs($user)
            ->putJson(route('day.update', [$habit, '2026-10-10']), ['status' => 'clean'])
            ->assertOk()
            ->assertJsonPath('stats.current', 2)
            ->assertJsonPath('stats.last_30', 2);

        // A slip today resets the streak but only costs one day of the 30.
        $this->actingAs($user)
            ->putJson(route('day.update', [$habit, '2026-10-10']), ['status' => 'slip'])
            ->assertOk()
            ->assertJsonPath('stats.current', 0)
            ->assertJsonPath('stats.longest', 1)
            ->assertJsonPath('stats.last_30', 1)
            ->assertJsonPath('stats.slip_total', 1);

        $this->assertDatabaseCount('days', 2);
    }

    public function test_habits_are_tracked_independently(): void
    {
        $user = User::factory()->create();
        $a = $user->habits()->create(['name' => 'A']);
        $b = $user->habits()->create(['name' => 'B']);

        $this->actingAs($user)->putJson(route('day.update', [$a, '2026-10-10']), ['status' => 'slip']);

        $this->actingAs($user)
            ->putJson(route('day.update', [$b, '2026-10-10']), ['status' => 'clean'])
            ->assertJsonPath('stats.current', 1)
            ->assertJsonPath('stats.slip_total', 0);
    }

    public function test_clearing_a_day_removes_it(): void
    {
        $user = User::factory()->create();
        $habit = $user->habits()->create(['name' => 'Sugar']);
        $habit->days()->create(['date' => '2026-10-10', 'slipped' => true]);

        $this->actingAs($user)
            ->putJson(route('day.update', [$habit, '2026-10-10']), ['status' => 'none'])
            ->assertOk()
            ->assertJsonPath('stats.slip_total', 0);

        $this->assertDatabaseCount('days', 0);
    }

    public function test_future_days_cannot_be_logged_or_viewed(): void
    {
        $user = User::factory()->create();
        $habit = $user->habits()->create(['name' => 'Sugar']);

        $this->actingAs($user)
            ->putJson(route('day.update', [$habit, '2026-10-11']), ['status' => 'clean'])
            ->assertStatus(422);

        $this->actingAs($user)
            ->get(route('day.show', '2026-10-11'))
            ->assertRedirect(route('day.show'));
    }

    public function test_invalid_dates_and_statuses_are_rejected(): void
    {
        $user = User::factory()->create();
        $habit = $user->habits()->create(['name' => 'Sugar']);

        $this->actingAs($user)->get('/day/2026-02-31')->assertNotFound();

        $this->actingAs($user)
            ->putJson(route('day.update', [$habit, '2026-10-10']), ['status' => 'maybe'])
            ->assertUnprocessable();
    }

    public function test_you_cannot_log_or_see_someone_elses_habit(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $theirs = $other->habits()->create(['name' => 'Private thing']);

        $this->actingAs($me)
            ->putJson(route('day.update', [$theirs, '2026-10-10']), ['status' => 'clean'])
            ->assertNotFound();

        $this->actingAs($me)->get(route('day.show'))->assertDontSee('Private thing');
        $this->actingAs($me)->get(route('overview'))->assertDontSee('Private thing');

        $this->assertDatabaseCount('days', 0);
    }

    public function test_overview_renders_a_grid_per_habit(): void
    {
        $user = User::factory()->create();
        $habit = $user->habits()->create(['name' => 'Nail biting']);
        $habit->days()->create(['date' => '2026-10-10', 'slipped' => false]);

        $this->actingAs($user)
            ->get(route('overview'))
            ->assertOk()
            ->assertSee('Nail biting')
            ->assertSee('of the last 30 days clean')
            ->assertSee('Sat 10 Oct 2026: clean');
    }

    public function test_login_link_logs_in_and_lands_on_today(): void
    {
        $user = User::factory()->create();
        $url = URL::temporarySignedRoute('login.verify', now()->addMinutes(15), ['user' => $user->id]);

        $this->get($url)->assertRedirect(route('day.show', absolute: false));
        $this->assertAuthenticatedAs($user);
    }
}
