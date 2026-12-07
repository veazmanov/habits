<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each user has a few habits they're trying to quit, in their own order.
        Schema::create('habits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // One row per logged day per habit. A day with no row is "not logged"
        // (grey); slipped = false is a clean day (green), true a slip (red).
        Schema::create('days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('habit_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->boolean('slipped');
            $table->timestamps();

            $table->unique(['habit_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('days');
        Schema::dropIfExists('habits');
    }
};
