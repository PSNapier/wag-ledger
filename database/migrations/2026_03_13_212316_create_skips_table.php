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
        Schema::create('skips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('roster_entry_id')->constrained('daily_roster_entries')->cascadeOnDelete();
            $table->foreignId('skip_reason_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skipped_by')->constrained('users')->cascadeOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skips');
    }
};
