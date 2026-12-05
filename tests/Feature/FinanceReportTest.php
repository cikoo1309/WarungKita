<?php

use App\Enums\CostStatus;
use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductTrackingMode;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\ReportService;

function financeSale(string $total, CostStatus $costStatus, ?string $unitCost, ?User $user = null): Sale
{
    $sale = Sale::factory()->create([
        'user_id' => $user?->id ?? User::factory(),
        'subtotal' => $total,
        'total_amount' => $total,
        'sold_at' => now(),
    ]);

    $sale->items()->create([
        'product_name' => 'Produk uji',
        'stock_tracking_mode' => ProductTrackingMode::NotTracked,
        'quantity' => 1,
        'unit_price' => $total,
        'discount_amount' => 0,
        'subtotal' => $total,
        'unit_cost_snapshot' => $unitCost,
        'cogs_status' => $costStatus,
    ]);

    return $sale;
}

function financePayment(Sale $sale, PaymentMethod $method, string $amount): Payment
{
    return $sale->payments()->create([
        'user_id' => $sale->user_id,
        'cash_session_id' => null,
        'method' => $method,
        'amount' => $amount,
        'amount_received' => $method === PaymentMethod::Cash ? $amount : null,
        'change_amount' => $method === PaymentMethod::Cash ? '0.00' : null,
        'confirmation_status' => PaymentConfirmationStatus::Confirmed,
        'confirmed_by' => $sale->user_id,
        'confirmed_at' => now(),
        'paid_at' => now(),
    ]);
}

it('menghitung omzet, cakupan HPP, dan estimasi laba operasional', function () {
    $admin = User::factory()->admin()->create();

    financeSale('30000', CostStatus::Known, '10000.000000', $admin);
    financeSale('10000', CostStatus::Unknown, null, $admin);

    $category = ExpenseCategory::factory()->create();
    Expense::factory()->create([
        'expense_category_id' => $category->id,
        'amount' => '4000',
        'expense_date' => now('Asia/Jakarta')->toDateString(),
        'paid_at' => now(),
        'payment_method' => PaymentMethod::BankTransfer,
    ]);

    $timezone = (string) config('dapurkita.business_timezone');
    $summary = app(FinanceService::class)->summary(
        now($timezone)->startOfDay(),
        now($timezone)->endOfDay(),
    );

    expect($summary['revenue'])->toBe('40000.00')
        ->and($summary['known_revenue'])->toBe('30000.00')
        ->and($summary['unknown_revenue'])->toBe('10000.00')
        ->and($summary['known_cogs'])->toBe('10000.00')
        ->and($summary['gross_profit'])->toBe('30000.00')
        ->and($summary['expenses'])->toBe('4000.00')
        ->and($summary['estimated_profit'])->toBe('26000.00')
        ->and($summary['known_items'])->toBe(1)
        ->and($summary['unknown_items'])->toBe(1)
        ->and($summary['cogs_coverage_percent'])->toBe(75.0);

    $this->actingAs($admin)
        ->get(route('reports.finance'))
        ->assertOk()
        ->assertSee('Laporan keuangan')
        ->assertSee('26.000,00')
        ->assertSee('75,0%');
});

it('memisahkan void dan non-tunai dari laporan penjualan serta arus kas', function () {
    $admin = User::factory()->admin()->create();

    $cashSale = financeSale('20000', CostStatus::Known, '1000.000000', $admin);
    financePayment($cashSale, PaymentMethod::Cash, '20000');

    $qrisSale = financeSale('10000', CostStatus::Known, '1000.000000', $admin);
    financePayment($qrisSale, PaymentMethod::Qris, '10000');

    $voidSale = Sale::factory()->voided()->create([
        'user_id' => $admin->id,
        'subtotal' => '15000',
        'total_amount' => '15000',
        'sold_at' => now(),
        'voided_at' => now(),
    ]);
    financePayment($voidSale, PaymentMethod::Cash, '15000');

    $purchase = Purchase::factory()->posted()->create([
        'subtotal' => '30000',
        'total_amount' => '30000',
        'purchased_at' => now(),
    ]);

    $purchase->payments()->create([
        'user_id' => $admin->id,
        'cash_session_id' => null,
        'method' => PaymentMethod::Cash,
        'amount' => '7000',
        'paid_at' => now(),
        'confirmation_status' => PaymentConfirmationStatus::Confirmed,
        'confirmed_by' => $admin->id,
        'confirmed_at' => now(),
    ]);

    $category = ExpenseCategory::factory()->create();
    Expense::factory()->create([
        'expense_category_id' => $category->id,
        'amount' => '3000',
        'expense_date' => now('Asia/Jakarta')->toDateString(),
        'paid_at' => now(),
        'payment_method' => PaymentMethod::Cash,
    ]);

    $timezone = (string) config('dapurkita.business_timezone');
    $from = now($timezone)->startOfDay();
    $to = now($timezone)->endOfDay();

    $sales = app(ReportService::class)->sales($from, $to);

    expect($sales['count'])->toBe(2)
        ->and($sales['revenue'])->toBe('30000.00')
        ->and($sales['void_count'])->toBe(1)
        ->and($sales['void_total'])->toBe('15000.00');

    $finance = app(FinanceService::class)->summary($from, $to);

    expect($finance['cash_in_sales'])->toBe('20000.00')
        ->and($finance['cash_out_supplier_payments'])->toBe('7000.00')
        ->and($finance['cash_out_expenses'])->toBe('3000.00')
        ->and($finance['cash_in'])->toBe('20000.00')
        ->and($finance['cash_out'])->toBe('10000.00')
        ->and($finance['cash_net'])->toBe('10000.00')
        ->and($finance['supplier_payable'])->toBe('23000.00');

    $this->actingAs($admin)
        ->get(route('reports.sales'))
        ->assertOk()
        ->assertSee('Laporan penjualan')
        ->assertSee('15.000,00');
});

it('membatasi laporan dan export hanya untuk admin', function () {
    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($admin)
        ->get(route('reports.sales.export'))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $this->actingAs($admin)
        ->get(route('reports.finance.export'))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $this->actingAs($cashier)->get(route('reports.sales'))->assertForbidden();
    $this->actingAs($cashier)->get(route('reports.finance'))->assertForbidden();
    $this->actingAs($cashier)->get(route('reports.inventory'))->assertForbidden();
    $this->actingAs($cashier)->get(route('reports.purchases'))->assertForbidden();
    $this->actingAs($cashier)->get(route('reports.sales.export'))->assertForbidden();
    $this->actingAs($cashier)->get(route('reports.finance.export'))->assertForbidden();
});

it('menampilkan laporan inventaris dan pembelian', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('reports.inventory'))->assertOk()->assertSee('Laporan inventaris');
    $this->actingAs($admin)->get(route('reports.purchases'))->assertOk()->assertSee('Laporan pembelian');
});
