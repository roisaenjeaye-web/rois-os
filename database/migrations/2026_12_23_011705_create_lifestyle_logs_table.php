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
        Schema::create('lifestyle_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 20);
            $table->string('activity');
            $table->unsignedInteger('duration_minutes');
            $table->text('notes')->nullable();
            $table->dateTime('logged_at');
            $table->timestamps();

            $table->index(['category', 'logged_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lifestyle_logs');
    }
};
