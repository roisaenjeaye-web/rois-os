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
        Schema::create('cashflows', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20);
            $table->string('category', 100);
            $table->bigInteger('amount');
            $table->text('notes')->nullable();
            $table->dateTime('logged_at');
            $table->timestamps();

            $table->index(['logged_at', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cashflows');
    }
};
