<?php

namespace Database\Factories;

use App\Models\CourseAttendance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseAttendance>
 */
class CourseAttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'class_schedule_id' => null,
            'course_name' => 'Pemrograman Web',
            'meeting_number' => 1,
            'status' => CourseAttendance::STATUS_HADIR,
            'notes' => null,
            'attended_at' => now('Asia/Jakarta'),
        ];
    }
}
