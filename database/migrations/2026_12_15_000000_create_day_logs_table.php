<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('day_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->date('local_date');
            $table->unsignedSmallInteger('water_glasses')->default(0);
            $table->string('mood', 16)->nullable();
            $table->unsignedSmallInteger('energy')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'local_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('day_logs');
    }
};
