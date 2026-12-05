<?php

use App\Enums\CostStatus;
use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductTrackingMode;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\IdempotencyRecord;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Str;

function saleFinishedProduct(
    string $currentStock = '10',
    ?string $averageCost = '2.500000',
    string $sellingPrice = '10000',
): Product {
    $product = Product::factory()->finishedStock()->create([
        'selling_price' => $sellingPrice,
    ]);

    $product->stockItem?->update([
        'base_unit' => 'porsi',
        'current_stock' => $currentStock,
        'average_unit_cost' => $averageCost,
    ]);

    return $product->load('stockItem');
}

function saleManualProduct(string $sellingPrice = '15000'): Product
{
    return Product::factory()->manualMaterials()->create([
        'selling_price' => $sellingPrice,
    ]);
}

/**
 * @param  array<int, array<string, mixed>>  $items
 * @param  array<int, array<string, mixed>>  $payments
 * @return array<string, mixed>
 */
function saleCheckoutData(array $items, array $payments, ?string $key = null, ?string $notes = null): array
{
    return [
        'idempotency_key' => $key ?? (string) Str::uuid(),
        'items' => $items,
        'payments' => $payments,
        'notes' => $notes,
    ];
}

/**
 * @return array<string, mixed>
 */
function saleCashPayment(string $amount, ?string $received = null): array
{
    return [
        'method' => 'cash',
        'amount' => $amount,
        'amount_received' => $received ?? $amount,
    ];
}

it('menyelesaikan transaksi tunai dan memotong stok barang jadi', function () {
    $cashier = User::factory()->cashier()->create();
    $product = saleFinishedProduct('10', '2.500000', '10000');

    $response = $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $product->id, 'quantity' => 2]],
            [saleCashPayment('20000', '50000')],
        ))
        ->assertSessionHasNoErrors();

    $sale = Sale::query()->latest('id')->firstOrFail();

    $response->assertRedirect(route('cashier.show', $sale));

    expect($sale->status)->toBe(SaleStatus::Completed)
        ->and((string) $sale->subtotal)->toBe('20000.00')
        ->and((string) $sale->discount_amount)->toBe('0.00')
        ->and((string) $sale->total_amount)->toBe('20000.00')
        ->and($sale->user_id)->toBe($cashier->id)
        ->and($sale->invoice_number)->toStartWith('INV-');

    $item = $sale->items()->firstOrFail();
    $payment = $sale->payments()->firstOrFail();

    expect((string) $item->quantity)->toBe('2.0000')
        ->and((string) $item->unit_price)->toBe('10000.00')
        ->and((string) $item->subtotal)->toBe('20000.00')
        ->and((string) $item->unit_cost_snapshot)->toBe('2.500000')
        ->and($item->cogs_status)->toBe(CostStatus::Known);

    expect($payment->method)->toBe(PaymentMethod::Cash)
        ->and($payment->confirmation_status)->toBe(PaymentConfirmationStatus::Confirmed)
        ->and((string) $payment->amount)->toBe('20000.00')
        ->and((string) $payment->amount_received)->toBe('50000.00')
        ->and((string) $payment->change_amount)->toBe('30000.00')
        ->and($payment->confirmed_by)->toBe($cashier->id);

    expect((string) $product->stockItem->refresh()->current_stock)->toBe('8.0000');

    $movement = StockMovement::query()->where('movement_type', StockMovementType::Sale)->firstOrFail();

    expect((string) $movement->quantity_delta)->toBe('-2.0000')
        ->and((string) $movement->balance_after)->toBe('8.0000');

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'sale.completed',
        'subject_id' => $sale->id,
    ]);

    $this->assertDatabaseHas('idempotency_records', [
        'user_id' => $cashier->id,
        'action' => 'sale.checkout',
        'response_type' => 'sale',
        'response_id' => $sale->id,
    ]);
});

it('mengabaikan harga yang dimanipulasi dari frontend', function () {
    $cashier = User::factory()->cashier()->create();
    $product = saleFinishedProduct('10', null, '10000');

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [[
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => '1',
                'subtotal' => '1',
            ]],
            [saleCashPayment('10000')],
        ))
        ->assertSessionHasNoErrors();

    $sale = Sale::query()->latest('id')->firstOrFail();
    $item = $sale->items()->firstOrFail();

    expect((string) $sale->total_amount)->toBe('10000.00')
        ->and((string) $item->unit_price)->toBe('10000.00')
        ->and((string) $item->subtotal)->toBe('10000.00')
        ->and($item->cogs_status)->toBe(CostStatus::Unknown);
});

it('mendukung split payment tunai dan QRIS dengan konfirmasi manual', function () {
    $cashier = User::factory()->cashier()->create();
    $product = saleFinishedProduct('5', '2.000000', '35000');

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $product->id, 'quantity' => 1]],
            [
                saleCashPayment('20000', '20000'),
                ['method' => 'qris', 'amount' => '15000', 'confirmed' => true, 'reference_number' => 'QR-123'],
            ],
        ))
        ->assertSessionHasNoErrors();

    $sale = Sale::query()->latest('id')->firstOrFail();

    expect((string) $sale->total_amount)->toBe('35000.00')
        ->and($sale->payments()->count())->toBe(2)
        ->and($sale->payments()->where('method', PaymentMethod::Qris)->firstOrFail()->reference_number)->toBe('QR-123');

    $qris = $sale->payments()->where('method', PaymentMethod::Qris)->firstOrFail();

    expect($qris->confirmation_status)->toBe(PaymentConfirmationStatus::Confirmed)
        ->and($qris->amount_received)->toBeNull()
        ->and($qris->change_amount)->toBeNull()
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('4.0000');
});

it('menolak total pembayaran yang tidak sama dengan total transaksi', function () {
    $cashier = User::factory()->cashier()->create();
    $product = saleFinishedProduct('10', null, '10000');

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $product->id, 'quantity' => 1]],
            [saleCashPayment('9000')],
        ))
        ->assertSessionHasErrors('payments');

    expect(Sale::query()->count())->toBe(0)
        ->and(IdempotencyRecord::query()->count())->toBe(0)
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('10.0000');
});

it('menolak pembayaran non-tunai yang belum dikonfirmasi', function () {
    $cashier = User::factory()->cashier()->create();
    $product = saleFinishedProduct('10', null, '10000');

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $product->id, 'quantity' => 1]],
            [['method' => 'bank_transfer', 'amount' => '10000', 'confirmed' => false]],
        ))
        ->assertSessionHasErrors('payments.0.confirmed');

    expect(Sale::query()->count())->toBe(0)
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('10.0000');
});

it('menolak uang tunai yang diterima kurang dari nominal pembayaran', function () {
    $cashier = User::factory()->cashier()->create();
    $product = saleFinishedProduct('10', null, '10000');

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $product->id, 'quantity' => 1]],
            [saleCashPayment('10000', '9000')],
        ))
        ->assertSessionHasErrors('payments.0.amount_received');

    expect(Sale::query()->count())->toBe(0);
});

it('menolak produk yang tidak tersedia atau stok kurang tanpa mengubah data', function () {
    $cashier = User::factory()->cashier()->create();
    $unavailable = Product::factory()->finishedStock()->create([
        'selling_price' => '10000',
        'is_available' => false,
    ]);
    $unavailable->stockItem?->update(['current_stock' => '10']);

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $unavailable->id, 'quantity' => 1]],
            [saleCashPayment('10000')],
        ))
        ->assertSessionHasErrors('items.0.product_id');

    $product = saleFinishedProduct('1', null, '10000');

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $product->id, 'quantity' => 2]],
            [saleCashPayment('20000')],
        ))
        ->assertSessionHasErrors('items');

    expect(Sale::query()->count())->toBe(0)
        ->and(StockMovement::query()->count())->toBe(0)
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('1.0000');
});

it('tidak mengurangi stok dan menandai HPP unknown untuk produk bahan manual', function () {
    $cashier = User::factory()->cashier()->create();
    $product = saleManualProduct('15000');

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $product->id, 'quantity' => 2]],
            [saleCashPayment('30000')],
        ))
        ->assertSessionHasNoErrors();

    $sale = Sale::query()->latest('id')->firstOrFail();
    $item = $sale->items()->firstOrFail();

    expect($product->stock_item_id)->toBeNull()
        ->and($item->stock_tracking_mode)->toBe(ProductTrackingMode::ManualMaterials)
        ->and($item->cogs_status)->toBe(CostStatus::Unknown)
        ->and($item->unit_cost_snapshot)->toBeNull()
        ->and(StockMovement::query()->count())->toBe(0)
        ->and((string) $sale->total_amount)->toBe('30000.00');
});

it('mengembalikan transaksi yang sama ketika idempotency key dikirim ulang', function () {
    $cashier = User::factory()->cashier()->create();
    $product = saleFinishedProduct('10', '2.500000', '10000');
    $key = (string) Str::uuid();
    $payload = saleCheckoutData(
        [['product_id' => $product->id, 'quantity' => 2]],
        [saleCashPayment('20000')],
        $key,
    );

    $first = $this->actingAs($cashier)
        ->post(route('cashier.checkout'), $payload)
        ->assertSessionHasNoErrors();

    $sale = Sale::query()->latest('id')->firstOrFail();

    $second = $this->actingAs($cashier)
        ->post(route('cashier.checkout'), $payload)
        ->assertSessionHasNoErrors();

    $first->assertRedirect(route('cashier.show', $sale));
    $second->assertRedirect(route('cashier.show', $sale));

    expect(Sale::query()->count())->toBe(1)
        ->and($sale->payments()->count())->toBe(1)
        ->and(StockMovement::query()->where('movement_type', StockMovementType::Sale)->count())->toBe(1)
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('8.0000');
});

it('menolak idempotency key yang dipakai dengan data berbeda', function () {
    $cashier = User::factory()->cashier()->create();
    $product = saleFinishedProduct('10', null, '10000');
    $key = (string) Str::uuid();

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $product->id, 'quantity' => 1]],
            [saleCashPayment('10000')],
            $key,
        ))
        ->assertSessionHasNoErrors();

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $product->id, 'quantity' => 2]],
            [saleCashPayment('20000')],
            $key,
        ))
        ->assertSessionHasErrors('idempotency_key');

    expect(Sale::query()->count())->toBe(1)
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('9.0000');
});

it('membatalkan transaksi admin dan mengembalikan stok barang jadi', function () {
    $cashier = User::factory()->cashier()->create();
    $admin = User::factory()->admin()->create();
    $product = saleFinishedProduct('10', '2.500000', '10000');

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), saleCheckoutData(
            [['product_id' => $product->id, 'quantity' => 3]],
            [saleCashPayment('30000')],
        ))
        ->assertSessionHasNoErrors();

    $sale = Sale::query()->latest('id')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('sales.void', $sale), ['reason' => 'Pelanggan membatalkan pesanan.'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('cashier.show', $sale));

    $sale->refresh();

    expect($sale->status)->toBe(SaleStatus::Void)
        ->and($sale->voided_by)->toBe($admin->id)
        ->and($sale->void_reason)->toBe('Pelanggan membatalkan pesanan.')
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('10.0000')
        ->and(StockMovement::query()->where('movement_type', StockMovementType::Reversal)->count())->toBe(1);

    $this->actingAs($admin)
        ->post(route('sales.void', $sale), ['reason' => 'Coba batalkan lagi.'])
        ->assertSessionHasErrors('sale');

    expect($sale->refresh()->status)->toBe(SaleStatus::Void)
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('10.0000');
});

it('membatasi kasir pada transaksinya sendiri dan melarang void', function () {
    $cashierA = User::factory()->cashier()->create();
    $cashierB = User::factory()->cashier()->create();
    $admin = User::factory()->admin()->create();
    $product = saleFinishedProduct('10', null, '10000');

    $this->actingAs($cashierA)->post(route('cashier.checkout'), saleCheckoutData(
        [['product_id' => $product->id, 'quantity' => 1]],
        [saleCashPayment('10000')],
    ));
    $saleA = Sale::query()->latest('id')->firstOrFail();

    $this->actingAs($cashierB)->post(route('cashier.checkout'), saleCheckoutData(
        [['product_id' => $product->id, 'quantity' => 1]],
        [saleCashPayment('10000')],
    ));
    $saleB = Sale::query()->latest('id')->firstOrFail();

    $this->actingAs($cashierA)->get(route('dashboard'))->assertOk();

    $this->actingAs($cashierA)
        ->get(route('cashier.history'))
        ->assertOk()
        ->assertSee($saleA->invoice_number)
        ->assertDontSee($saleB->invoice_number);

    $this->actingAs($cashierA)->get(route('cashier.show', $saleB))->assertForbidden();

    $this->actingAs($cashierA)
        ->post(route('sales.void', $saleA), ['reason' => 'Tidak berwenang.'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('cashier.show', $saleB))
        ->assertOk()
        ->assertSee($saleB->invoice_number);
});

it('menampilkan halaman kasir untuk admin dan kasir', function () {
    $product = saleFinishedProduct('10');
    $cashier = User::factory()->cashier()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($cashier)
        ->get(route('cashier.index'))
        ->assertOk()
        ->assertSee($product->name)
        ->assertSee('Checkout');

    $this->actingAs($admin)->get(route('cashier.index'))->assertOk();
});
