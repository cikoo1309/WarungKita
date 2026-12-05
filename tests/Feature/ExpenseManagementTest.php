<?php

use App\Enums\ExpenseStatus;
use App\Models\CashSession;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;

/**
 * @return array<string, mixed>
 */
function expenseTestData(ExpenseCategory $category, string $method = 'bank_transfer', string $amount = '15000'): array
{
    return [
        'expense_category_id' => $category->id,
        'description' => 'Isi ulang gas dapur.',
        'amount' => $amount,
        'expense_date' => now('Asia/Jakarta')->toDateString(),
        'paid_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        'payment_method' => $method,
        'notes' => 'Pembelian operasional.',
    ];
}

it('mencatat pengeluaran non-tunai tanpa sesi kas', function () {
    $admin = User::factory()->admin()->create();
    $category = ExpenseCategory::factory()->create(['name' => 'Gas']);

    $this->actingAs($admin)
        ->post(route('expenses.store'), expenseTestData($category))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('expenses.index'));

    $expense = Expense::query()->firstOrFail();

    expect($expense->status)->toBe(ExpenseStatus::Posted)
        ->and((string) $expense->amount)->toBe('15000.00')
        ->and($expense->cash_session_id)->toBeNull()
        ->and($expense->user_id)->toBe($admin->id)
        ->and($expense->expense_category_id)->toBe($category->id);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'expense.created',
        'subject_id' => $expense->id,
    ]);

    $this->actingAs($admin)
        ->get(route('expenses.index'))
        ->assertOk()
        ->assertSee('Isi ulang gas dapur.')
        ->assertSee('Gas');
});

it('mewajibkan sesi kas aktif untuk pengeluaran tunai', function () {
    config()->set('dapurkita.features.cash_sessions', true);

    $admin = User::factory()->admin()->create();
    $category = ExpenseCategory::factory()->create();

    $this->actingAs($admin)
        ->post(route('expenses.store'), expenseTestData($category, 'cash'))
        ->assertSessionHasErrors('cash_session');

    expect(Expense::query()->count())->toBe(0);

    $this->actingAs($admin)->post(route('cash-sessions.store'), ['opening_cash' => 50000]);

    $session = CashSession::query()->firstOrFail();

    $this->actingAs($admin)
        ->post(route('expenses.store'), expenseTestData($category, 'cash'))
        ->assertSessionHasNoErrors();

    expect(Expense::query()->firstOrFail()->cash_session_id)->toBe($session->id);
});

it('membatalkan pengeluaran dengan alasan dan tidak menghapus data', function () {
    $admin = User::factory()->admin()->create();
    $expense = Expense::factory()->create([
        'description' => 'Perbaikan etalase.',
        'amount' => '25000',
    ]);

    $this->actingAs($admin)
        ->post(route('expenses.void', $expense), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    expect($expense->refresh()->status)->toBe(ExpenseStatus::Posted);

    $this->actingAs($admin)
        ->post(route('expenses.void', $expense), ['reason' => 'Salah input nominal.'])
        ->assertSessionHasNoErrors();

    $expense->refresh();

    expect($expense->status)->toBe(ExpenseStatus::Void)
        ->and($expense->voided_by)->toBe($admin->id)
        ->and($expense->void_reason)->toBe('Salah input nominal.')
        ->and($expense->voided_at)->not->toBeNull();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'expense.voided',
        'subject_id' => $expense->id,
    ]);

    $this->actingAs($admin)
        ->post(route('expenses.void', $expense), ['reason' => 'Coba lagi.'])
        ->assertSessionHasErrors('reason');
});

it('mengelola kategori pengeluaran dan menolak kategori nonaktif', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('expense-categories.store'), ['name' => 'Transportasi'])
        ->assertSessionHasNoErrors();

    $category = ExpenseCategory::query()->firstOrFail();

    expect($category->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->post(route('expense-categories.store'), ['name' => 'Transportasi'])
        ->assertSessionHasErrors('name');

    $this->actingAs($admin)
        ->put(route('expense-categories.update', $category), ['name' => 'Transport'])
        ->assertSessionHasNoErrors();

    expect($category->refresh()->name)->toBe('Transport');

    $this->actingAs($admin)
        ->patch(route('expense-categories.status', $category))
        ->assertSessionHasNoErrors();

    expect($category->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->post(route('expenses.store'), expenseTestData($category))
        ->assertSessionHasErrors('expense_category_id');

    $this->actingAs($admin)
        ->get(route('expense-categories.index'))
        ->assertOk()
        ->assertSee('Transport');
});

it('membatasi pengeluaran hanya untuk admin', function () {
    $cashier = User::factory()->cashier()->create();
    $expense = Expense::factory()->create();

    $this->actingAs($cashier)->get(route('expenses.index'))->assertForbidden();
    $this->actingAs($cashier)->post(route('expenses.store'), [])->assertForbidden();
    $this->actingAs($cashier)->post(route('expenses.void', $expense), ['reason' => 'Tes'])->assertForbidden();
    $this->actingAs($cashier)->get(route('expense-categories.index'))->assertForbidden();

    expect($expense->refresh()->status)->toBe(ExpenseStatus::Posted)
        ->and(CashSession::query()->count())->toBe(0);
});
