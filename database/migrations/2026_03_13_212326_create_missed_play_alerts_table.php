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
        Schema::create('missed_play_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('roster_entry_id')->constrained('daily_roster_entries')->cascadeOnDelete();
            $table->timestamp('sent_at');
            $table->json('notified_users')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('missed_play_alerts');
    }
};
