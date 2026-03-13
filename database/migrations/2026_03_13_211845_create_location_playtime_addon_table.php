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
        Schema::create('location_playtime_addon', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('playtime_addon_id')->constrained()->cascadeOnDelete();
            $table->integer('additional_minutes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['location_id', 'playtime_addon_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('location_playtime_addon');
    }
};
