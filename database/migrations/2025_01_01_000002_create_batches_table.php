<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('channel');
            $table->string('priority');
            $table->text('message');
            $table->string('idempotency_key')->nullable();
            $table->unsignedInteger('total_recipients')->default(0);
            $table->timestamps();

            $table->index('idempotency_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
