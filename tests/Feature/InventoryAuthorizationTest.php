<?php

use App\Models\StockItem;
use App\Models\StockItemUnit;
use App\Models\User;

function inventoryAuthorizationItem(): StockItem
{
    $stockItem = StockItem::factory()->ingredient()->create([
        'name' => 'Gula',
        'base_unit' => 'g',
        'current_stock' => 0,
    ]);

    StockItemUnit::factory()->for($stockItem)->create([
        'unit_code' => 'g',
        'unit_label' => 'g',
        'conversion_factor_to_base' => 1,
        'is_base_unit' => true,
    ]);

    return $stockItem;
}

it('mengizinkan admin membuka seluruh halaman inventaris', function () {
    $admin = User::factory()->admin()->create();
    $stockItem = inventoryAuthorizationItem();

    $routes = [
        route('inventory.index'),
        route('inventory.show', $stockItem),
        route('inventory.reconcile'),
        route('ingredients.create'),
        route('ingredients.edit', $stockItem),
    ];

    foreach ($routes as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }
});

it('mengizinkan kasir melihat ketersediaan stok tanpa aksi perubahan', function () {
    $cashier = User::factory()->cashier()->create();
    $stockItem = inventoryAuthorizationItem();

    $this->actingAs($cashier)
        ->get(route('inventory.index'))
        ->assertOk()
        ->assertSee($stockItem->name)
        ->assertDontSee('Tambah bahan');

    $this->actingAs($cashier)
        ->get(route('inventory.show', $stockItem))
        ->assertOk()
        ->assertSee($stockItem->name)
        ->assertDontSee('Catat saldo awal')
        ->assertDontSee('Penyesuaian stok')
        ->assertDontSee('Catat konsumsi');
});

it('menolak kasir membuka aksi dan mengubah inventaris', function () {
    $cashier = User::factory()->cashier()->create();
    $stockItem = inventoryAuthorizationItem();

    $this->actingAs($cashier)->get(route('inventory.reconcile'))->assertForbidden();
    $this->actingAs($cashier)->get(route('ingredients.create'))->assertForbidden();
    $this->actingAs($cashier)->get(route('ingredients.edit', $stockItem))->assertForbidden();

    $this->actingAs($cashier)
        ->post(route('ingredients.store'), [
            'name' => 'Garam',
            'base_unit' => 'g',
        ])
        ->assertForbidden();

    $this->actingAs($cashier)
        ->post(route('inventory.opening.store', $stockItem), ['quantity' => 10])
        ->assertForbidden();

    $this->actingAs($cashier)
        ->post(route('inventory.adjustments.store', $stockItem), [
            'direction' => 'in',
            'quantity' => 10,
            'reason_code' => 'damage',
        ])
        ->assertForbidden();

    $this->actingAs($cashier)
        ->post(route('inventory.consumptions.store'), [
            'stock_item_id' => $stockItem->id,
            'quantity' => 1,
        ])
        ->assertForbidden();

    $this->actingAs($cashier)
        ->post(route('inventory.units.store', $stockItem), [
            'unit_code' => 'kg',
            'unit_label' => 'Kilogram',
            'conversion_factor_to_base' => 1000,
        ])
        ->assertForbidden();

    expect($stockItem->refresh()->units()->count())->toBe(1);
});

it('mengalihkan tamu ke halaman masuk', function () {
    $this->get(route('inventory.index'))->assertRedirect(route('login'));
});
