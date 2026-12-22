<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('course_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_schedule_id')->nullable()->constrained('class_schedules')->nullOnDelete();
            $table->string('course_name');
            $table->unsignedTinyInteger('meeting_number')->default(1);
            $table->string('status', 20)->default('hadir');
            $table->text('notes')->nullable();
            $table->dateTime('attended_at');
            $table->timestamps();

            $table->index(['course_name', 'attended_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_attendances');
    }
};
