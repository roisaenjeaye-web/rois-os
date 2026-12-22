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
        Schema::create('budget_settings', function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('daily_limit')->default(50000);
            $table->bigInteger('weekly_limit')->default(350000);
            $table->bigInteger('monthly_limit')->default(1500000);
            $table->bigInteger('big_expense_threshold')->default(100000);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budget_settings');
    }
};
