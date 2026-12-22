<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\BettaScheduleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BettaSchedule extends Model
{
    /** @use HasFactory<BettaScheduleFactory> */
    use HasFactory;

    public const ACTIVITIES = [
        'puasa' => 'Puasa',
        'ganti_air' => 'Ganti Air',
        'karantina' => 'Karantina',
        'panen_jentik' => 'Panen Jentik',
    ];

    public const TYPE_WEEKLY = 'weekly';

    public const TYPE_INTERVAL = 'interval';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tank_name',
        'activity',
        'schedule_type',
        'schedule_value',
        'last_done_at',
        'notes',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_done_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function activityLabel(): string
    {
        return self::ACTIVITIES[$this->activity] ?? ucfirst(str_replace('_', ' ', $this->activity));
    }

    public function isDoneToday(?CarbonInterface $date = null): bool
    {
        if ($this->last_done_at === null) {
            return false;
        }

        $target = $date ?? now();

        return $this->last_done_at->isSameDay($target);
    }

    public function isDueOn(?CarbonInterface $date = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $target = ($date ?? now())->copy();

        if ($this->isDoneToday($target)) {
            return false;
        }

        if ($this->schedule_type === self::TYPE_WEEKLY) {
            $scheduledDay = ClassSchedule::normalizeDay((string) $this->schedule_value);
            $todayName = mb_strtolower($target->englishDayOfWeek);

            return $scheduledDay === $todayName;
        }

        if ($this->schedule_type === self::TYPE_INTERVAL) {
            if ($this->last_done_at === null) {
                return true;
            }

            $intervalDays = max(1, (int) $this->schedule_value);
            $daysElapsed = $this->last_done_at->copy()->startOfDay()->diffInDays($target->copy()->startOfDay());

            return $daysElapsed >= $intervalDays;
        }

        return false;
    }

    /**
     * @param  Builder<BettaSchedule>  $query
     * @return Builder<BettaSchedule>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
