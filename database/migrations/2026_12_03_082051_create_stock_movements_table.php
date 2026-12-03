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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('movement_type', 30);
            $table->decimal('quantity_delta', 18, 4);
            $table->decimal('balance_before', 18, 4);
            $table->decimal('balance_after', 18, 4);
            $table->decimal('unit_cost_snapshot', 20, 6)->nullable();
            $table->string('reason_code', 40)->nullable();
            $table->text('notes')->nullable();
            $table->nullableMorphs('reference');
            $table->timestamp('created_at')->nullable();

            $table->index(['stock_item_id', 'created_at']);
            $table->index('movement_type');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
