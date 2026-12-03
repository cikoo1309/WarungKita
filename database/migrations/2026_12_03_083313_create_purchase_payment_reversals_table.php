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
        Schema::create('purchase_payment_reversals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('reversed_by')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('cash_session_id')->nullable();
            $table->decimal('amount', 18, 2);
            $table->text('reason');
            $table->dateTime('reversed_at');
            $table->timestamps();

            $table->index('purchase_payment_id');
            $table->index('reversed_by');
            $table->index('cash_session_id');
            $table->index('reversed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_payment_reversals');
    }
};
