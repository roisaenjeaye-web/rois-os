<?php

namespace App\Models;

use Database\Factories\ClassScheduleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSchedule extends Model
{
    /** @use HasFactory<ClassScheduleFactory> */
    use HasFactory;

    public const DAY_LABELS = [
        'monday' => 'Senin',
        'tuesday' => 'Selasa',
        'wednesday' => 'Rabu',
        'thursday' => 'Kamis',
        'friday' => 'Jumat',
        'saturday' => 'Sabtu',
        'sunday' => 'Minggu',
    ];

    public const DAY_ALIASES = [
        'monday' => 'monday',
        'mon' => 'monday',
        'senin' => 'monday',
        'tuesday' => 'tuesday',
        'tue' => 'tuesday',
        'selasa' => 'tuesday',
        'wednesday' => 'wednesday',
        'wed' => 'wednesday',
        'rabu' => 'wednesday',
        'thursday' => 'thursday',
        'thu' => 'thursday',
        'kamis' => 'thursday',
        'friday' => 'friday',
        'fri' => 'friday',
        'jumat' => 'friday',
        "jum'at" => 'friday',
        'saturday' => 'saturday',
        'sat' => 'saturday',
        'sabtu' => 'saturday',
        'sunday' => 'sunday',
        'sun' => 'sunday',
        'minggu' => 'sunday',
        'ahad' => 'sunday',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'day_of_week',
        'course_name',
        'start_time',
        'end_time',
        'room_or_link',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function normalizeDay(string $day): ?string
    {
        $normalized = mb_strtolower(trim($day));

        return self::DAY_ALIASES[$normalized] ?? null;
    }

    public function dayLabel(): string
    {
        return self::DAY_LABELS[$this->day_of_week] ?? ucfirst($this->day_of_week);
    }

    /**
     * @return HasMany<CourseAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(CourseAttendance::class);
    }

    /**
     * @param  Builder<ClassSchedule>  $query
     * @return Builder<ClassSchedule>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<ClassSchedule>  $query
     * @return Builder<ClassSchedule>
     */
    public function scopeForDay(Builder $query, string $dayOfWeek): Builder
    {
        $canonical = self::normalizeDay($dayOfWeek) ?? mb_strtolower($dayOfWeek);

        return $query->where('day_of_week', $canonical);
    }
}
