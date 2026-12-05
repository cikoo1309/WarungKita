<?php

use App\Enums\CostStatus;
use App\Enums\ProductionStatus;
use App\Enums\ProductTrackingMode;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\ProductionConsumption;
use App\Models\StockItem;
use App\Models\StockItemUnit;
use App\Models\StockMovement;
use App\Models\User;

function productionIngredient(
    string $baseUnit = 'g',
    string $currentStock = '0',
    ?string $averageCost = null,
): StockItem {
    $stockItem = StockItem::factory()->ingredient()->create([
        'base_unit' => $baseUnit,
        'current_stock' => $currentStock,
        'average_unit_cost' => $averageCost,
    ]);

    StockItemUnit::factory()->for($stockItem)->create([
        'unit_code' => $baseUnit,
        'unit_label' => $baseUnit,
        'conversion_factor_to_base' => 1,
        'is_base_unit' => true,
    ]);

    return $stockItem->refresh();
}

function productionFinishedProduct(
    string $baseUnit = 'porsi',
    string $currentStock = '0',
    ?string $averageCost = null,
): Product {
    $product = Product::factory()->finishedStock()->create();

    $product->stockItem?->update([
        'base_unit' => $baseUnit,
        'current_stock' => $currentStock,
        'average_unit_cost' => $averageCost,
    ]);

    return $product->load('stockItem');
}

it('mencatat produksi dan memindahkan stok dalam satu transaksi', function () {
    $admin = User::factory()->admin()->create();
    $flour = productionIngredient('g', '1000', '0.010000');
    $beef = productionIngredient('g', '500', '0.050000');
    $product = productionFinishedProduct('porsi');

    $response = $this->actingAs($admin)
        ->post(route('production.store'), [
            'product_id' => $product->id,
            'produced_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'quantity_produced' => 10,
            'notes' => 'Batch pagi.',
            'consumptions' => [
                ['stock_item_id' => $flour->id, 'unit_code' => 'g', 'quantity' => 500],
                ['stock_item_id' => $beef->id, 'unit_code' => 'g', 'quantity' => 100],
            ],
        ])
        ->assertSessionHasNoErrors();

    $batch = ProductionBatch::query()->latest('id')->firstOrFail();

    $response->assertRedirect(route('production.show', $batch));

    $this->actingAs($admin)
        ->get(route('production.show', $batch))
        ->assertOk()
        ->assertSee('Bahan yang dipakai')
        ->assertSee($flour->name)
        ->assertSee('Balik produksi');

    expect($batch->status)->toBe(ProductionStatus::Posted)
        ->and($batch->cost_status)->toBe(CostStatus::Estimated)
        ->and((string) $batch->quantity_produced)->toBe('10.0000')
        ->and((string) $batch->total_material_cost)->toBe('10.00')
        ->and((string) $batch->estimated_unit_cost)->toBe('1.000000');

    expect((string) $flour->refresh()->current_stock)->toBe('500.0000')
        ->and((string) $beef->refresh()->current_stock)->toBe('400.0000');

    $outputStockItem = $product->stockItem->refresh();

    expect((string) $outputStockItem->current_stock)->toBe('10.0000')
        ->and((string) $outputStockItem->average_unit_cost)->toBe('1.000000');

    $this->assertDatabaseHas('production_consumptions', [
        'production_batch_id' => $batch->id,
        'ingredient_stock_item_id' => $flour->id,
        'base_quantity' => 500,
        'unit_cost_snapshot' => 0.01,
        'line_cost' => 5,
    ]);

    expect(StockMovement::query()->whereBelongsTo($flour)->where('movement_type', StockMovementType::ProductionInput)->count())->toBe(1)
        ->and(StockMovement::query()->where('movement_type', StockMovementType::ProductionOutput)->count())->toBe(1)
        ->and(StockMovement::query()->where('reference_type', (new ProductionBatch)->getMorphClass())->count())->toBe(3);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'production.created',
        'subject_id' => $batch->id,
    ]);
});

it('mengonversi satuan bahan saat mencatat produksi', function () {
    $admin = User::factory()->admin()->create();
    $flour = productionIngredient('g', '5000', '0.010000');

    StockItemUnit::factory()->for($flour)->create([
        'unit_code' => 'kg',
        'unit_label' => 'Kilogram',
        'conversion_factor_to_base' => 1000,
        'is_base_unit' => false,
    ]);

    $product = productionFinishedProduct('porsi');

    $this->actingAs($admin)
        ->post(route('production.store'), [
            'product_id' => $product->id,
            'produced_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'quantity_produced' => 2,
            'consumptions' => [
                ['stock_item_id' => $flour->id, 'unit_code' => 'kg', 'quantity' => 0.5],
            ],
        ])
        ->assertSessionHasNoErrors();

    $consumption = ProductionConsumption::query()->latest('id')->firstOrFail();

    expect((string) $flour->refresh()->current_stock)->toBe('4500.0000')
        ->and($consumption->input_unit_code)->toBe('kg')
        ->and((string) $consumption->conversion_factor_to_base)->toBe('1000.0000')
        ->and((string) $consumption->base_quantity)->toBe('500.0000')
        ->and((string) $consumption->unit_cost_snapshot)->toBe('0.010000')
        ->and((string) $consumption->line_cost)->toBe('5.00');
});

it('menolak produksi ketika stok bahan tidak mencukupi tanpa mengubah data', function () {
    $admin = User::factory()->admin()->create();
    $flour = productionIngredient('g', '10', '0.010000');
    $product = productionFinishedProduct('porsi');

    $this->actingAs($admin)
        ->post(route('production.store'), [
            'product_id' => $product->id,
            'produced_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'quantity_produced' => 5,
            'consumptions' => [
                ['stock_item_id' => $flour->id, 'unit_code' => 'g', 'quantity' => 500],
            ],
        ])
        ->assertSessionHasErrors('quantity');

    expect(ProductionBatch::query()->count())->toBe(0)
        ->and(ProductionConsumption::query()->count())->toBe(0)
        ->and((string) $flour->refresh()->current_stock)->toBe('10.0000')
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('0.0000');
});

it('menolak produk yang bukan stok produk jadi sebagai hasil produksi', function () {
    $admin = User::factory()->admin()->create();
    $flour = productionIngredient('g', '1000', '0.010000');
    $product = Product::factory()->manualMaterials()->create();

    $this->actingAs($admin)
        ->post(route('production.store'), [
            'product_id' => $product->id,
            'produced_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'quantity_produced' => 5,
            'consumptions' => [
                ['stock_item_id' => $flour->id, 'unit_code' => 'g', 'quantity' => 100],
            ],
        ])
        ->assertSessionHasErrors('product_id');

    expect(ProductionBatch::query()->count())->toBe(0)
        ->and($product->refresh()->stock_tracking_mode)->toBe(ProductTrackingMode::ManualMaterials);
});

it('mewajibkan minimal satu bahan pada produksi', function () {
    $admin = User::factory()->admin()->create();
    $product = productionFinishedProduct('porsi');

    $this->actingAs($admin)
        ->post(route('production.store'), [
            'product_id' => $product->id,
            'produced_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'quantity_produced' => 5,
            'consumptions' => [],
        ])
        ->assertSessionHasErrors('consumptions');

    expect(ProductionBatch::query()->count())->toBe(0);
});

it('menandai biaya produksi belum diketahui ketika biaya bahan tidak tersedia', function () {
    $admin = User::factory()->admin()->create();
    $flour = productionIngredient('g', '1000');
    $product = productionFinishedProduct('porsi');

    $this->actingAs($admin)
        ->post(route('production.store'), [
            'product_id' => $product->id,
            'produced_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'quantity_produced' => 5,
            'consumptions' => [
                ['stock_item_id' => $flour->id, 'unit_code' => 'g', 'quantity' => 100],
            ],
        ])
        ->assertSessionHasNoErrors();

    $batch = ProductionBatch::query()->latest('id')->firstOrFail();
    $consumption = ProductionConsumption::query()->latest('id')->firstOrFail();

    expect($batch->cost_status)->toBe(CostStatus::Unknown)
        ->and($batch->total_material_cost)->toBeNull()
        ->and($batch->estimated_unit_cost)->toBeNull()
        ->and($consumption->unit_cost_snapshot)->toBeNull()
        ->and($consumption->line_cost)->toBeNull()
        ->and($product->stockItem->refresh()->average_unit_cost)->toBeNull();
});

it('membalik produksi dan mengembalikan stok bahan serta produk jadi', function () {
    $admin = User::factory()->admin()->create();
    $flour = productionIngredient('g', '1000', '0.010000');
    $product = productionFinishedProduct('porsi');

    $this->actingAs($admin)
        ->post(route('production.store'), [
            'product_id' => $product->id,
            'produced_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'quantity_produced' => 4,
            'consumptions' => [
                ['stock_item_id' => $flour->id, 'unit_code' => 'g', 'quantity' => 400],
            ],
        ])
        ->assertSessionHasNoErrors();

    $batch = ProductionBatch::query()->latest('id')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('production.reverse', $batch), ['reason' => 'Salah input jumlah.'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('production.show', $batch));

    $batch->refresh();

    expect($batch->status)->toBe(ProductionStatus::Reversed)
        ->and($batch->reversed_by)->toBe($admin->id)
        ->and($batch->reversal_reason)->toBe('Salah input jumlah.')
        ->and((string) $flour->refresh()->current_stock)->toBe('1000.0000')
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('0.0000');

    expect(StockMovement::query()->where('movement_type', StockMovementType::Reversal)->count())->toBe(2);

    $this->actingAs($admin)
        ->post(route('production.reverse', $batch), ['reason' => 'Coba balik lagi.'])
        ->assertSessionHasErrors('production');

    expect($batch->refresh()->status)->toBe(ProductionStatus::Reversed);
});

it('menolak pembalik ketika stok produk jadi tidak mencukupi', function () {
    $admin = User::factory()->admin()->create();
    $flour = productionIngredient('g', '1000', '0.010000');
    $product = productionFinishedProduct('porsi');

    $this->actingAs($admin)
        ->post(route('production.store'), [
            'product_id' => $product->id,
            'produced_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'quantity_produced' => 10,
            'consumptions' => [
                ['stock_item_id' => $flour->id, 'unit_code' => 'g', 'quantity' => 500],
            ],
        ])
        ->assertSessionHasNoErrors();

    $batch = ProductionBatch::query()->latest('id')->firstOrFail();

    $product->stockItem->update(['current_stock' => 5]);

    $this->actingAs($admin)
        ->post(route('production.reverse', $batch), ['reason' => 'Koreksi.'])
        ->assertSessionHasErrors('production');

    expect($batch->refresh()->status)->toBe(ProductionStatus::Posted)
        ->and((string) $flour->refresh()->current_stock)->toBe('500.0000');
});

it('menampilkan halaman produksi untuk admin', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('production.index'))->assertOk();
    $this->actingAs($admin)->get(route('production.create'))->assertOk();
});

it('mencegah kasir mengakses produksi', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)->get(route('production.index'))->assertForbidden();
    $this->actingAs($cashier)->get(route('production.create'))->assertForbidden();
    $this->actingAs($cashier)
        ->post(route('production.store'), [])
        ->assertForbidden();
});
