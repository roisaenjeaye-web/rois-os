<?php

namespace Database\Seeders;

use App\Models\BettaSchedule;
use App\Models\Cashflow;
use App\Models\ClassSchedule;
use App\Models\Note;
use App\Models\Task;
use App\Models\TradeLog;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $now = now('Asia/Jakarta');

        ClassSchedule::query()->create([
            'day_of_week' => mb_strtolower($now->englishDayOfWeek),
            'course_name' => 'Pemrograman Web Lanjut',
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'room_or_link' => 'Lab Komputer 2',
            'is_active' => true,
        ]);

        Task::query()->create([
            'title' => 'Review Tugas Mingguan rois-os',
            'source' => Task::SOURCE_KULIAH,
            'deadline' => $now->copy()->addDay()->setTime(23, 59),
            'status' => Task::STATUS_PENDING,
            'reminded_level' => 0,
        ]);

        BettaSchedule::query()->create([
            'tank_name' => 'Tank Alpha',
            'activity' => 'ganti_air',
            'schedule_type' => BettaSchedule::TYPE_INTERVAL,
            'schedule_value' => '3',
            'last_done_at' => $now->copy()->subDays(3),
            'notes' => 'Ganti air 50% + daun ketapang',
            'is_active' => true,
        ]);

        Cashflow::query()->create([
            'type' => Cashflow::TYPE_INCOME,
            'category' => 'Uang Saku',
            'amount' => 1500000,
            'notes' => 'Alokasi bulanan',
            'logged_at' => $now,
        ]);

        TradeLog::query()->create([
            'pair' => 'XAUUSD',
            'result' => TradeLog::RESULT_WIN,
            'pnl_amount' => 45.50,
            'notes' => 'London session pullback setup',
            'traded_at' => $now,
        ]);

        Note::query()->create([
            'title' => 'Catatan Setup rois-os',
            'content' => 'Gunakan perintah /help di Telegram untuk melihat seluruh perintah automasi.',
            'tags' => 'rois-os,panduan',
        ]);
    }
}
