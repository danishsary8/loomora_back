<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A day can hold several intentions (B-060): each row gets a position, and the
 * unique key moves from (user, day) to (user, day, position). Existing rows become position 0.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_intentions', function (Blueprint $table) {
            $table->unsignedSmallInteger('position')->default(0)->after('local_date');
        });

        Schema::table('daily_intentions', function (Blueprint $table) {
            $table->unique(['user_id', 'local_date', 'position']);
            $table->dropUnique(['user_id', 'local_date']);
        });
    }

    /** Fails while any day still has more than one intention, so no row is ever dropped. */
    public function down(): void
    {
        Schema::table('daily_intentions', function (Blueprint $table) {
            $table->unique(['user_id', 'local_date']);
            $table->dropUnique(['user_id', 'local_date', 'position']);
        });

        Schema::table('daily_intentions', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};
