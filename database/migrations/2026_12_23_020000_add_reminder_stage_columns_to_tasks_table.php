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
            $table->string('reminded_stage', 16)->nullable()->after('reminded_level');
            $table->timestamp('last_reminded_at')->nullable()->after('reminded_stage');

            $table->index(['status', 'reminded_stage', 'deadline'], 'tasks_reminder_stage_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex('tasks_reminder_stage_idx');
            $table->dropColumn(['reminded_stage', 'last_reminded_at']);
        });
    }
};
