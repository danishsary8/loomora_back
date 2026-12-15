<?php

use App\Models\Habit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('habits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', Habit::MAX_TITLE_LENGTH);
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->index(['user_id', 'position']);
        });

        Schema::create('habit_checks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('habit_id')->constrained()->cascadeOnDelete();
            $table->date('local_date');
            $table->timestamps();

            $table->unique(['habit_id', 'local_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habit_checks');
        Schema::dropIfExists('habits');
    }
};
