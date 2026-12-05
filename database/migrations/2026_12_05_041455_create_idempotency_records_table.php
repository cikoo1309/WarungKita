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
        Schema::create('idempotency_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('action', 50);
            $table->string('key', 100);
            $table->string('request_hash', 64);
            $table->string('response_type', 50)->nullable();
            $table->unsignedBigInteger('response_id')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'action', 'key']);
            $table->index(['response_type', 'response_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('idempotency_records');
    }
};
