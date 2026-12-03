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
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_item_id')->constrained()->restrictOnDelete();
            $table->decimal('input_quantity', 18, 4);
            $table->string('input_unit_code', 20);
            $table->decimal('conversion_factor_to_base', 18, 4);
            $table->decimal('base_quantity', 18, 4);
            $table->decimal('unit_cost_input', 18, 2);
            $table->decimal('unit_cost_per_base', 20, 6);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();

            $table->index('purchase_id');
            $table->index('stock_item_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
    }
};
