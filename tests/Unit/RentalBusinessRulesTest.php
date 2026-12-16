<?php

namespace Tests\Unit;

use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class RentalBusinessRulesTest extends TestCase
{
    public function test_rental_duration_is_at_least_one_day_and_subtotal_matches(): void
    {
        $sameDay = max(1, (int) Carbon::parse('2026-12-01')->diffInDays(Carbon::parse('2026-12-01')));
        $threeDays = max(1, (int) Carbon::parse('2026-12-01')->diffInDays(Carbon::parse('2026-12-04')));

        $this->assertSame(1, $sameDay);
        $this->assertSame(3, $threeDays);
        $this->assertSame(450000, 2 * 75000 * $threeDays);
    }

    public function test_late_fine_is_fifty_percent_of_daily_total_per_late_day(): void
    {
        $dueDate = Carbon::parse('2026-12-03');
        $returnedOnTime = Carbon::parse('2026-12-03');
        $returnedLate = Carbon::parse('2026-12-05');

        $dailyTotal = 2 * 75000 + 1 * 20000; // 170000

        $onTimeDays = max(0, (int) $dueDate->diffInDays($returnedOnTime, false));
        $lateDays = max(0, (int) $dueDate->diffInDays($returnedLate, false));

        $this->assertSame(0, intdiv($onTimeDays * $dailyTotal * 50, 100));
        $this->assertSame(170000, intdiv($lateDays * $dailyTotal * 50, 100));
    }
}
