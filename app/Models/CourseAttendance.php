<?php

namespace App\Models;

use Database\Factories\CourseAttendanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseAttendance extends Model
{
    /** @use HasFactory<CourseAttendanceFactory> */
    use HasFactory;

    public const TARGET_MEETINGS = 15;

    public const STATUS_HADIR = 'hadir';

    public const STATUS_IZIN = 'izin';

    public const STATUS_SAKIT = 'sakit';

    public const STATUS_ALPA = 'alpa';

    public const STATUSES = [
        self::STATUS_HADIR => 'Hadir',
        self::STATUS_IZIN => 'Izin',
        self::STATUS_SAKIT => 'Sakit',
        self::STATUS_ALPA => 'Alpa',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'class_schedule_id',
        'course_name',
        'meeting_number',
        'status',
        'notes',
        'attended_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meeting_number' => 'integer',
            'attended_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ClassSchedule, $this>
     */
    public function classSchedule(): BelongsTo
    {
        return $this->belongsTo(ClassSchedule::class);
    }
}
