<?php

namespace Tests\Unit;

use App\Services\StreakCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class StreakCalculatorTest extends TestCase
{
    private CarbonImmutable $today;

    protected function setUp(): void
    {
        parent::setUp();
        $this->today = CarbonImmutable::parse('2026-10-10');
    }

    public function test_no_days_means_no_streaks(): void
    {
        $stats = (new StreakCalculator)->calculate([], $this->today);

        $this->assertSame(['last_30' => 0, 'current' => 0, 'longest' => 0, 'clean_total' => 0, 'slip_total' => 0], $stats);
    }

    public function test_current_streak_counts_back_from_today(): void
    {
        $statuses = [
            '2026-10-07' => 'slip',
            '2026-10-08' => 'clean',
            '2026-10-09' => 'clean',
            '2026-10-10' => 'clean',
        ];

        $this->assertSame(3, (new StreakCalculator)->current($statuses, $this->today));
    }

    public function test_unlogged_today_does_not_break_the_streak(): void
    {
        $statuses = ['2026-10-08' => 'clean', '2026-10-09' => 'clean'];

        $this->assertSame(2, (new StreakCalculator)->current($statuses, $this->today));
    }

    public function test_a_slip_today_resets_current_streak(): void
    {
        $statuses = ['2026-10-09' => 'clean', '2026-10-10' => 'slip'];

        $this->assertSame(0, (new StreakCalculator)->current($statuses, $this->today));
    }

    public function test_an_unlogged_gap_breaks_a_streak(): void
    {
        $statuses = [
            '2026-10-01' => 'clean',
            '2026-10-02' => 'clean',
            // 10-03 not logged
            '2026-10-04' => 'clean',
        ];

        $calc = new StreakCalculator;
        $this->assertSame(2, $calc->longest($statuses));
    }

    public function test_longest_streak_spans_month_boundaries(): void
    {
        $statuses = [
            '2026-09-29' => 'clean',
            '2026-09-30' => 'clean',
            '2026-10-01' => 'clean',
            '2026-10-02' => 'slip',
            '2026-10-03' => 'clean',
        ];

        $stats = (new StreakCalculator)->calculate($statuses, $this->today);

        $this->assertSame(3, $stats['longest']);
        $this->assertSame(4, $stats['clean_total']);
        $this->assertSame(1, $stats['slip_total']);
    }

    public function test_last_30_counts_clean_days_in_the_window_only(): void
    {
        $statuses = [
            '2026-09-10' => 'clean', // 31 days ago: outside the window
            '2026-09-11' => 'clean', // 30th day back: inside
            '2026-10-01' => 'slip',
            '2026-10-09' => 'clean',
            '2026-10-10' => 'clean',
        ];

        $this->assertSame(3, (new StreakCalculator)->cleanInWindow($statuses, $this->today));
    }
}
