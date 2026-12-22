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
        Schema::create('trade_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('pair', 20)->default('XAUUSD');
            $table->string('result', 10);
            $table->decimal('pnl_amount', 12, 2);
            $table->text('notes')->nullable();
            $table->dateTime('traded_at');
            $table->timestamps();

            $table->index(['traded_at', 'result']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trade_logs');
    }
};
