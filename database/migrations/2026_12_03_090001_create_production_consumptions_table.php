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
        Schema::create('production_consumptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('ingredient_stock_item_id')->constrained('stock_items')->restrictOnDelete();
            $table->decimal('input_quantity', 18, 4);
            $table->string('input_unit_code', 20);
            $table->decimal('conversion_factor_to_base', 18, 4);
            $table->decimal('base_quantity', 18, 4);
            $table->decimal('unit_cost_snapshot', 20, 6)->nullable();
            $table->decimal('line_cost', 18, 2)->nullable();
            $table->timestamps();

            $table->index('production_batch_id');
            $table->index('ingredient_stock_item_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_consumptions');
    }
};
