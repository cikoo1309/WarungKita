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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('cash_session_id')->nullable();
            $table->string('method', 20);
            $table->decimal('amount', 18, 2);
            $table->decimal('amount_received', 18, 2)->nullable();
            $table->decimal('change_amount', 18, 2)->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->string('confirmation_status', 20)->default('confirmed');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('paid_at');
            $table->timestamps();

            $table->index('sale_id');
            $table->index('user_id');
            $table->index('cash_session_id');
            $table->index('method');
            $table->index('confirmation_status');
            $table->index('paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
