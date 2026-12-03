<?php

namespace Tests\Unit;

use App\Support\ScheduleWindow;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class ScheduleWindowTest extends TestCase
{
    public function test_allows_returns_true_when_no_schedules_enabled(): void
    {
        $this->assertTrue(ScheduleWindow::allows([], Carbon::parse('2026-11-23 12:00:00')));
        $this->assertTrue(ScheduleWindow::allows([
            ['name' => 'Disabled', 'days' => [1, 2, 3], 'start' => '08:00', 'end' => '17:00', 'enabled' => false],
        ], Carbon::parse('2026-11-23 12:00:00')));
    }

    public function test_intraday_schedule_allows_within_window(): void
    {
        // 2026-11-23 is Monday (ISO weekday 1)
        $schedules = [
            ['name' => 'Work', 'days' => [1, 2, 3, 4, 5], 'start' => '08:00', 'end' => '17:00', 'enabled' => true],
        ];

        // Before window
        $this->assertFalse(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 07:59:00')));
        // Inside window
        $this->assertTrue(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 08:00:00')));
        $this->assertTrue(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 12:30:00')));
        $this->assertTrue(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 16:59:00')));
        // After window
        $this->assertFalse(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 17:00:00')));

        // Saturday (ISO weekday 6) - not in days
        $this->assertFalse(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-28 12:00:00')));
    }

    public function test_overnight_schedule_crosses_midnight_correctly(): void
    {
        // Scheduled only on Monday night (days: [1]), from 22:00 to 04:00 (Tuesday morning)
        $schedules = [
            ['name' => 'Night Shift', 'days' => [1], 'start' => '22:00', 'end' => '04:00', 'enabled' => true],
        ];

        // Monday 21:59 - before start
        $this->assertFalse(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 21:59:00')));
        // Monday 22:00 - started
        $this->assertTrue(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 22:00:00')));
        // Monday 23:59 - evening portion
        $this->assertTrue(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 23:59:00')));

        // Tuesday 00:00 - immediately after midnight!
        $this->assertTrue(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-24 00:00:00')));
        // Tuesday 02:30 - middle of the night
        $this->assertTrue(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-24 02:30:00')));
        // Tuesday 03:59 - just before end
        $this->assertTrue(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-24 03:59:00')));
        // Tuesday 04:00 - end reached
        $this->assertFalse(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-24 04:00:00')));

        // Monday early morning (02:00) should NOT be active because Sunday was not in days
        $this->assertFalse(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 02:00:00')));
        // Tuesday night (22:30) should NOT be active because Tuesday was not in days
        $this->assertFalse(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-24 22:30:00')));
    }

    public function test_onward_schedule_until_midnight(): void
    {
        $schedules = [
            ['name' => 'Evening Onward', 'days' => [1], 'start' => '18:00', 'end' => null, 'enabled' => true],
        ];

        $this->assertFalse(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 17:59:00')));
        $this->assertTrue(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 18:00:00')));
        $this->assertTrue(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-23 23:59:00')));
        // Next day (Tuesday) 00:01
        $this->assertFalse(ScheduleWindow::allows($schedules, Carbon::parse('2026-11-24 00:01:00')));
    }
}
