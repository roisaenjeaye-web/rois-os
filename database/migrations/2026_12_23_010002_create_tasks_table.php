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
        Schema::create('tasks', function (Blueprint $table): void {
            $table->id();
            $table->string('external_uid')->nullable()->unique();
            $table->string('title');
            $table->string('source', 20)->default('pribadi');
            $table->dateTime('deadline');
            $table->string('status', 20)->default('pending');
            $table->string('link', 1000)->nullable();
            $table->unsignedTinyInteger('reminded_level')->default(0);
            $table->timestamps();

            $table->index(['status', 'deadline']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
