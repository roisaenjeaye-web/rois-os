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
        Schema::table('tasks', function (Blueprint $table): void {
            $table->index(['status', 'updated_at'], 'tasks_status_updated_idx');
        });

        Schema::table('course_attendances', function (Blueprint $table): void {
            $table->index('attended_at', 'course_attendances_attended_at_idx');
        });

        Schema::table('lifestyle_logs', function (Blueprint $table): void {
            $table->index('logged_at', 'lifestyle_logs_logged_at_idx');
        });

        Schema::table('kingdom_events', function (Blueprint $table): void {
            $table->index('occurred_at', 'kingdom_events_occurred_at_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex('tasks_status_updated_idx');
        });

        Schema::table('course_attendances', function (Blueprint $table): void {
            $table->dropIndex('course_attendances_attended_at_idx');
        });

        Schema::table('lifestyle_logs', function (Blueprint $table): void {
            $table->dropIndex('lifestyle_logs_logged_at_idx');
        });

        Schema::table('kingdom_events', function (Blueprint $table): void {
            $table->dropIndex('kingdom_events_occurred_at_idx');
        });
    }
};
