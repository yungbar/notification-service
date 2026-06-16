<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('notification_id')->constrained('notifications')->cascadeOnDelete();
            $table->string('status');
            $table->string('detail')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['notification_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_events');
    }
};
