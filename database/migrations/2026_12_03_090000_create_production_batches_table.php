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
        Schema::create('production_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('output_stock_item_id')->constrained('stock_items')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_produced', 18, 4);
            $table->string('status', 20)->default('posted');
            $table->dateTime('produced_at');
            $table->decimal('total_material_cost', 18, 2)->nullable();
            $table->decimal('estimated_unit_cost', 20, 6)->nullable();
            $table->string('cost_status', 20)->default('unknown');
            $table->text('notes')->nullable();
            $table->dateTime('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('reversal_reason')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('produced_at');
            $table->index('product_id');
            $table->index('output_stock_item_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_batches');
    }
};
