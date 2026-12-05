<?php

use App\Enums\CashSessionStatus;
use App\Models\CashSession;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Str;

function cashSessionProduct(string $currentStock = '10', string $averageCost = '2000'): Product
{
    $product = Product::factory()->finishedStock()->create([
        'selling_price' => '20000',
    ]);

    $product->stockItem?->update([
        'base_unit' => 'porsi',
        'current_stock' => $currentStock,
        'average_unit_cost' => $averageCost,
    ]);

    return $product->load('stockItem');
}

/**
 * @return array<string, mixed>
 */
function cashSessionCheckoutData(Product $product, string $method, string $amount): array
{
    return [
        'idempotency_key' => (string) Str::uuid(),
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ],
        'payments' => [
            [
                'method' => $method,
                'amount' => $amount,
                'amount_received' => $method === 'cash' ? $amount : null,
                'confirmed' => $method !== 'cash',
            ],
        ],
    ];
}

/**
 * @return array<string, mixed>
 */
function cashSessionExpenseData(string $amount, string $method = 'cash'): array
{
    return [
        'expense_category_id' => ExpenseCategory::factory()->create()->id,
        'description' => 'Gas dan kebersihan.',
        'amount' => $amount,
        'expense_date' => now('Asia/Jakarta')->toDateString(),
        'paid_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        'payment_method' => $method,
    ];
}

it('membuka satu sesi kas dan menolak sesi kedua', function () {
    config()->set('dapurkita.features.cash_sessions', true);

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('cash-sessions.store'), [
            'opening_cash' => 100000,
            'notes' => 'Modal pagi.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('cash-sessions.index'));

    $session = CashSession::query()->firstOrFail();

    expect($session->status)->toBe(CashSessionStatus::Open)
        ->and((string) $session->opening_cash)->toBe('100000.00')
        ->and($session->opened_by)->toBe($admin->id);

    $this->actingAs($admin)
        ->post(route('cash-sessions.store'), ['opening_cash' => 50000])
        ->assertSessionHasErrors('opening_cash');

    expect(CashSession::query()->count())->toBe(1);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'cash_session.opened',
        'subject_id' => $session->id,
    ]);
});

it('mengaitkan transaksi tunai ke sesi aktif dan menghitung expected cash', function () {
    config()->set('dapurkita.features.cash_sessions', true);

    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create();
    $product = cashSessionProduct();

    $this->actingAs($admin)->post(route('cash-sessions.store'), [
        'opening_cash' => 50000,
    ])->assertSessionHasNoErrors();

    $session = CashSession::query()->firstOrFail();

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), cashSessionCheckoutData($product, 'cash', '20000'))
        ->assertSessionHasNoErrors();

    $sale = Sale::query()->latest('id')->firstOrFail();
    $salePayment = $sale->payments()->firstOrFail();

    expect($salePayment->cash_session_id)->toBe($session->id);

    $this->actingAs($admin)
        ->post(route('expenses.store'), cashSessionExpenseData('5000'))
        ->assertSessionHasNoErrors();

    $expense = Expense::query()->latest('id')->firstOrFail();

    expect($expense->cash_session_id)->toBe($session->id);

    $purchase = Purchase::factory()->posted()->create([
        'subtotal' => '30000',
        'total_amount' => '30000',
    ]);

    $this->actingAs($admin)
        ->post(route('purchases.payments.store', $purchase), [
            'amount' => '10000',
            'method' => 'cash',
            'paid_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ])
        ->assertSessionHasNoErrors();

    $purchasePayment = PurchasePayment::query()->latest('id')->firstOrFail();

    expect($purchasePayment->cash_session_id)->toBe($session->id);

    $this->actingAs($admin)
        ->get(route('cash-sessions.index'))
        ->assertOk()
        ->assertSee('55.000,00')
        ->assertSee($sale->invoice_number);

    $this->actingAs($admin)
        ->post(route('cash-sessions.close', $session), [
            'counted_cash' => 54000,
            'notes' => 'Kurang satu lembar.',
        ])
        ->assertSessionHasNoErrors();

    $session->refresh();

    expect($session->status)->toBe(CashSessionStatus::Closed)
        ->and((string) $session->expected_cash_at_close)->toBe('55000.00')
        ->and((string) $session->counted_cash)->toBe('54000.00')
        ->and((string) $session->cash_difference)->toBe('-1000.00')
        ->and($session->closed_by)->toBe($admin->id);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'cash_session.closed',
        'subject_id' => $session->id,
    ]);
});

it('menolak transaksi tunai tanpa sesi aktif tetapi mengizinkan non-tunai', function () {
    config()->set('dapurkita.features.cash_sessions', true);

    $cashier = User::factory()->cashier()->create();
    $product = cashSessionProduct('5');

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), cashSessionCheckoutData($product, 'cash', '20000'))
        ->assertSessionHasErrors('cash_session');

    expect(Sale::query()->count())->toBe(0)
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('5.0000');

    $this->actingAs($cashier)
        ->post(route('cashier.checkout'), cashSessionCheckoutData($product, 'qris', '20000'))
        ->assertSessionHasNoErrors();

    $sale = Sale::query()->latest('id')->firstOrFail();
    $payment = $sale->payments()->firstOrFail();

    expect($payment->cash_session_id)->toBeNull()
        ->and((string) $product->stockItem->refresh()->current_stock)->toBe('4.0000');
});

it('mewajibkan catatan saat ada selisih kas', function () {
    config()->set('dapurkita.features.cash_sessions', true);

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('cash-sessions.store'), [
        'opening_cash' => 10000,
    ])->assertSessionHasNoErrors();

    $session = CashSession::query()->firstOrFail();

    $this->actingAs($admin)
        ->post(route('cash-sessions.close', $session), ['counted_cash' => 9000])
        ->assertSessionHasErrors('notes');

    expect($session->refresh()->status)->toBe(CashSessionStatus::Open);

    $this->actingAs($admin)
        ->post(route('cash-sessions.close', $session), [
            'counted_cash' => 9000,
            'notes' => 'Uang kembalian kurang.',
        ])
        ->assertSessionHasNoErrors();

    expect((string) $session->refresh()->cash_difference)->toBe('-1000.00');
});

it('menonaktifkan modul lewat feature flag dan membatasi akses kasir', function () {
    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create();

    config()->set('dapurkita.features.cash_sessions', false);

    $this->actingAs($admin)->get(route('cash-sessions.index'))->assertNotFound();

    config()->set('dapurkita.features.cash_sessions', true);

    $this->actingAs($cashier)->get(route('cash-sessions.index'))->assertForbidden();
    $this->actingAs($cashier)->post(route('cash-sessions.store'), ['opening_cash' => 10000])->assertForbidden();
});

it('menyimpan pembayaran tunai penjualan dengan sesi kas yang benar', function () {
    config()->set('dapurkita.features.cash_sessions', true);

    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create();
    $product = cashSessionProduct();

    $this->actingAs($admin)->post(route('cash-sessions.store'), ['opening_cash' => 0]);
    $session = CashSession::query()->firstOrFail();

    $this->actingAs($cashier)->post(route('cashier.checkout'), cashSessionCheckoutData($product, 'cash', '20000'));

    $payment = Payment::query()->latest('id')->firstOrFail();

    expect($payment->cash_session_id)->toBe($session->id);
});
