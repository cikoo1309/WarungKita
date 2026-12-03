<?php

use App\Enums\StockAdjustmentReason;
use App\Enums\StockItemType;
use App\Enums\StockMovementType;
use App\Models\StockItem;
use App\Models\StockItemUnit;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\InventoryService;

function stockItemWithBaseUnit(string $baseUnit = 'g', mixed $currentStock = 0): StockItem
{
    $stockItem = StockItem::factory()->ingredient()->create([
        'base_unit' => $baseUnit,
        'current_stock' => $currentStock,
    ]);

    StockItemUnit::factory()->for($stockItem)->create([
        'unit_code' => $baseUnit,
        'unit_label' => $baseUnit,
        'conversion_factor_to_base' => 1,
        'is_base_unit' => true,
    ]);

    return $stockItem;
}

it('membuat bahan beserta satuan dasar dan saldo awal', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)
        ->post(route('ingredients.store'), [
            'name' => 'Beras',
            'base_unit' => 'g',
            'minimum_stock' => 500,
            'opening_stock' => 2500,
            'opening_unit_cost' => 12.5,
            'opening_notes' => 'Stok awal dari catatan Warung.',
        ])
        ->assertSessionHasNoErrors();

    $stockItem = StockItem::query()->where('name', 'Beras')->firstOrFail();

    $response->assertRedirect(route('inventory.show', $stockItem));

    expect($stockItem->type)->toBe(StockItemType::Ingredient)
        ->and($stockItem->base_unit)->toBe('g')
        ->and((string) $stockItem->current_stock)->toBe('2500.0000')
        ->and((string) $stockItem->minimum_stock)->toBe('500.0000');

    $this->assertDatabaseHas('stock_item_units', [
        'stock_item_id' => $stockItem->id,
        'unit_code' => 'g',
        'is_base_unit' => true,
    ]);

    $movement = StockMovement::query()->whereBelongsTo($stockItem)->firstOrFail();

    expect($movement->movement_type)->toBe(StockMovementType::OpeningBalance)
        ->and($movement->user_id)->toBe($admin->id)
        ->and((string) $movement->quantity_delta)->toBe('2500.0000')
        ->and((string) $movement->balance_before)->toBe('0.0000')
        ->and((string) $movement->balance_after)->toBe('2500.0000')
        ->and((string) $movement->unit_cost_snapshot)->toBe('12.500000')
        ->and($movement->notes)->toBe('Stok awal dari catatan Warung.');

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'inventory.opening_balance',
        'subject_id' => $stockItem->id,
    ]);
});

it('menolak saldo awal kedua untuk bahan yang sama', function () {
    $admin = User::factory()->admin()->create();
    $stockItem = stockItemWithBaseUnit('g');
    app(InventoryService::class)->openingBalance($admin, $stockItem, 1000);

    $this->actingAs($admin)
        ->post(route('inventory.opening.store', $stockItem), [
            'quantity' => 500,
        ])
        ->assertSessionHasErrors('quantity');

    expect((string) $stockItem->refresh()->current_stock)->toBe('1000.0000')
        ->and(StockMovement::query()->whereBelongsTo($stockItem)->count())->toBe(1);
});

it('mencatat penyesuaian masuk dan keluar serta mewajibkan catatan untuk alasan lainnya', function () {
    $admin = User::factory()->admin()->create();
    $stockItem = stockItemWithBaseUnit();

    $this->actingAs($admin)
        ->post(route('inventory.adjustments.store', $stockItem), [
            'direction' => 'in',
            'quantity' => 100,
            'unit_code' => 'g',
            'reason_code' => StockAdjustmentReason::StockCountCorrection->value,
            'notes' => 'Koreksi hasil hitung.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('inventory.show', $stockItem));

    expect((string) $stockItem->refresh()->current_stock)->toBe('100.0000');

    $this->actingAs($admin)
        ->post(route('inventory.adjustments.store', $stockItem), [
            'direction' => 'out',
            'quantity' => 40,
            'unit_code' => 'g',
            'reason_code' => StockAdjustmentReason::Damage->value,
        ])
        ->assertSessionHasNoErrors();

    expect((string) $stockItem->refresh()->current_stock)->toBe('60.0000');

    $this->actingAs($admin)
        ->post(route('inventory.adjustments.store', $stockItem), [
            'direction' => 'out',
            'quantity' => 5,
            'unit_code' => 'g',
            'reason_code' => StockAdjustmentReason::Other->value,
        ])
        ->assertSessionHasErrors('notes');

    expect((string) $stockItem->refresh()->current_stock)->toBe('60.0000')
        ->and(StockMovement::query()->whereBelongsTo($stockItem)->count())->toBe(2);
});

it('menolak penyesuaian yang membuat stok negatif', function () {
    $admin = User::factory()->admin()->create();
    $stockItem = stockItemWithBaseUnit('g', 10);

    $this->actingAs($admin)
        ->post(route('inventory.adjustments.store', $stockItem), [
            'direction' => 'out',
            'quantity' => 11,
            'unit_code' => 'g',
            'reason_code' => StockAdjustmentReason::Damage->value,
        ])
        ->assertSessionHasErrors('quantity');

    expect((string) $stockItem->refresh()->current_stock)->toBe('10.0000')
        ->and(StockMovement::query()->whereBelongsTo($stockItem)->count())->toBe(0);
});

it('mengonversi satuan saat mencatat konsumsi bahan', function () {
    $admin = User::factory()->admin()->create();
    $stockItem = stockItemWithBaseUnit('g', 1000);

    StockItemUnit::factory()->for($stockItem)->create([
        'unit_code' => 'kg',
        'unit_label' => 'Kilogram',
        'conversion_factor_to_base' => 1000,
        'is_base_unit' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('inventory.consumptions.store'), [
            'stock_item_id' => $stockItem->id,
            'quantity' => 0.5,
            'unit_code' => 'kg',
            'notes' => 'Pemakaian dapur.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('inventory.show', $stockItem));

    $movement = StockMovement::query()->whereBelongsTo($stockItem)->firstOrFail();

    expect((string) $stockItem->refresh()->current_stock)->toBe('500.0000')
        ->and($movement->movement_type)->toBe(StockMovementType::Consumption)
        ->and((string) $movement->quantity_delta)->toBe('-500.0000')
        ->and((string) $movement->balance_after)->toBe('500.0000');
});

it('menolak konsumsi untuk produk jadi dan konsumsi melebihi stok', function () {
    $admin = User::factory()->admin()->create();
    $productStockItem = StockItem::factory()->product()->create(['current_stock' => 10]);
    $ingredient = stockItemWithBaseUnit('g', 100);

    $this->actingAs($admin)
        ->post(route('inventory.consumptions.store'), [
            'stock_item_id' => $productStockItem->id,
            'quantity' => 1,
        ])
        ->assertSessionHasErrors('stock_item_id');

    $this->actingAs($admin)
        ->post(route('inventory.consumptions.store'), [
            'stock_item_id' => $ingredient->id,
            'quantity' => 101,
            'unit_code' => 'g',
        ])
        ->assertSessionHasErrors('quantity');

    expect((string) $ingredient->refresh()->current_stock)->toBe('100.0000')
        ->and(StockMovement::query()->whereBelongsTo($ingredient)->count())->toBe(0);
});

it('menambah satuan dan menolak kode duplikat atau faktor tidak valid', function () {
    $admin = User::factory()->admin()->create();
    $stockItem = stockItemWithBaseUnit();

    $this->actingAs($admin)
        ->post(route('inventory.units.store', $stockItem), [
            'unit_code' => 'kg',
            'unit_label' => 'Kilogram',
            'conversion_factor_to_base' => 1000,
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('stock_item_units', [
        'stock_item_id' => $stockItem->id,
        'unit_code' => 'kg',
        'conversion_factor_to_base' => 1000,
    ]);

    $this->actingAs($admin)
        ->post(route('inventory.units.store', $stockItem), [
            'unit_code' => 'kg',
            'unit_label' => 'Kilogram',
            'conversion_factor_to_base' => 1000,
        ])
        ->assertSessionHasErrors('unit_code');

    $this->actingAs($admin)
        ->post(route('inventory.units.store', $stockItem), [
            'unit_code' => 'pack',
            'unit_label' => 'Pack',
            'conversion_factor_to_base' => 0,
        ])
        ->assertSessionHasErrors('conversion_factor_to_base');
});

it('memperbarui nama dan status bahan', function () {
    $admin = User::factory()->admin()->create();
    $stockItem = stockItemWithBaseUnit();

    $this->actingAs($admin)
        ->put(route('ingredients.update', $stockItem), [
            'name' => 'Beras Premium',
            'minimum_stock' => 250,
            'is_active' => '1',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('inventory.show', $stockItem));

    expect($stockItem->refresh()->name)->toBe('Beras Premium')
        ->and((string) $stockItem->minimum_stock)->toBe('250.0000')
        ->and($stockItem->is_active)->toBeTrue();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'inventory.ingredient_updated',
        'subject_id' => $stockItem->id,
    ]);
});

it('mendeteksi selisih saldo tersimpan dengan ledger', function () {
    $admin = User::factory()->admin()->create();
    $stockItem = stockItemWithBaseUnit();
    $inventory = app(InventoryService::class);

    $inventory->adjust(
        $admin,
        $stockItem,
        '5',
        StockAdjustmentReason::StockCountCorrection,
        null,
        'Koreksi awal.',
    );

    $stockItem->refresh()->update(['current_stock' => 7]);

    $row = $inventory->reconcile()->firstWhere('stock_item.id', $stockItem->id);

    expect($row)->not->toBeNull()
        ->and($row['ledger_balance'])->toBe('5.0000')
        ->and($row['current_stock'])->toBe('7.0000')
        ->and($row['difference'])->toBe('2.0000')
        ->and($row['is_consistent'])->toBeFalse();
});
