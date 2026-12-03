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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_item_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('sku', 50)->nullable()->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('selling_price', 18, 2)->default(0);
            $table->string('image_path', 255)->nullable();
            $table->string('stock_tracking_mode', 30);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index('category_id');
            $table->index('is_active');
            $table->index('is_available');
            $table->index('stock_tracking_mode');
            $table->index('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
