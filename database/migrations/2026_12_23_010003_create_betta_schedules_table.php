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
        Schema::create('betta_schedules', function (Blueprint $table): void {
            $table->id();
            $table->string('tank_name');
            $table->string('activity', 32);
            $table->string('schedule_type', 20);
            $table->string('schedule_value', 32);
            $table->dateTime('last_done_at')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('betta_schedules');
    }
};
