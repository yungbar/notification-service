<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('batch_id')->constrained('batches')->cascadeOnDelete();

            $table->string('subscriber_id');
            $table->string('channel');
            $table->string('priority');
            $table->string('recipient')->nullable();
            $table->text('message');

            $table->string('status')->default('queued');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('max_attempts');
            $table->string('provider_message_id')->nullable();
            $table->text('last_error')->nullable();

            /*
             * Business-level exactly-once guard: a hash of (idempotency key,
             * subscriber, channel). A replayed request produces the same key and
             * is rejected by this unique index. NULL for non-idempotent requests
             * (Postgres allows multiple NULLs in a unique index).
             */
            $table->string('dedup_key')->nullable()->unique();

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['subscriber_id', 'created_at']);
            $table->index('status');
            $table->index('provider_message_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
