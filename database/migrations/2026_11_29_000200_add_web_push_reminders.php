<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('personal_access_token_id')->index()->constrained()->cascadeOnDelete();
            $table->string('endpoint', 1024)->unique();
            $table->string('public_key', 87);
            $table->string('auth_token', 22);
            $table->string('content_encoding', 16);
            $table->string('user_agent')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('last_used_at')->nullable();
        });

        Schema::table('todos', function (Blueprint $table) {
            $table->timestampTz('reminder_pushed_at')->nullable();
        });

        DB::statement('CREATE INDEX todos_pending_push_idx ON todos (remind_at, id)
            WHERE remind_at IS NOT NULL AND reminder_pushed_at IS NULL AND done_at IS NULL
              AND remind_dismissed_at IS NULL AND deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX todos_pending_push_idx');
        Schema::table('todos', function (Blueprint $table) {
            $table->dropColumn('reminder_pushed_at');
        });
        Schema::dropIfExists('push_subscriptions');
    }
};
