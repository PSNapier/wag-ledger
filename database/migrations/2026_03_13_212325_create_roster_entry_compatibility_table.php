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
        Schema::create('roster_entry_compatibility', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_roster_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('compatibility_group_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['daily_roster_entry_id', 'compatibility_group_id'], 'roster_compat_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roster_entry_compatibility');
    }
};
