<?php

namespace Tests\Unit;

use App\Models\BettaSchedule;
use App\Services\IcsSyncService;
use Carbon\Carbon;
use Tests\TestCase;

class TimezoneAndBettaTest extends TestCase
{
    public function test_application_timezone_is_locked_to_asia_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', date_default_timezone_get());
    }

    public function test_betta_schedule_weekly_and_interval_due_calculation_respects_wib_calendar_days(): void
    {
        $sunday = Carbon::parse('2026-12-27 07:00:00', 'Asia/Jakarta');

        $weekly = new BettaSchedule([
            'tank_name' => 'Tank Weekly',
            'activity' => 'puasa',
            'schedule_type' => 'weekly',
            'schedule_value' => 'sunday',
            'last_done_at' => null,
            'is_active' => true,
        ]);

        $this->assertTrue($weekly->isDueOn($sunday));
        $this->assertFalse($weekly->isDueOn($sunday->copy()->addDay()));

        $weekly->last_done_at = $sunday->copy()->setTime(8, 0);
        $this->assertFalse($weekly->isDueOn($sunday->copy()->setTime(19, 0)));

        // Done Monday 20:00 WIB -> interval 3 days -> due Thursday 07:00 WIB (59h later, 3 calendar days!)
        $interval = new BettaSchedule([
            'tank_name' => 'Tank Interval',
            'activity' => 'ganti_air',
            'schedule_type' => 'interval',
            'schedule_value' => '3',
            'last_done_at' => Carbon::parse('2026-12-21 20:00:00', 'Asia/Jakarta'),
            'is_active' => true,
        ]);

        $this->assertFalse($interval->isDueOn(Carbon::parse('2026-12-23 07:00:00', 'Asia/Jakarta')));
        $this->assertTrue($interval->isDueOn(Carbon::parse('2026-12-24 07:00:00', 'Asia/Jakarta')));
    }

    public function test_ics_parser_converts_utc_and_all_day_dates_to_wib(): void
    {
        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'BEGIN:VEVENT',
            'UID:uid-utc',
            'SUMMARY:Tugas\, Terstruktur',
            'DTEND:20261225T165900Z',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'UID:uid-allday',
            'SUMMARY:Ujian Akhir',
            'DTSTART;VALUE=DATE:20261229',
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        $events = app(IcsSyncService::class)->parseEvents($ics);

        $this->assertCount(2, $events);
        $this->assertSame('Tugas, Terstruktur', $events[0]['summary']);
        $this->assertSame('2026-12-25 23:59', $events[0]['deadline']->format('Y-m-d H:i'));
        $this->assertSame('2026-12-29 23:59', $events[1]['deadline']->format('Y-m-d H:i'));
    }
}
