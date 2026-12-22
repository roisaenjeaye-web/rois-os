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
        Schema::create('kingdom_events', function (Blueprint $table): void {
            $table->id();
            $table->string('external_ref')->nullable()->unique();
            $table->string('event_type', 32)->default('new_order');
            $table->string('title');
            $table->bigInteger('amount')->default(0);
            $table->string('status', 20)->default('open');
            $table->string('payload_url', 1000)->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();

            $table->index(['status', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kingdom_events');
    }
};
