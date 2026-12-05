<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\CashSessionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockItemUnitController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::redirect('/', '/dashboard');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/more', fn () => view('more'))->name('more');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');

    Route::get('/cashier', [CashierController::class, 'index'])->name('cashier.index');
    Route::post('/cashier/checkout', [CashierController::class, 'checkout'])->name('cashier.checkout');
    Route::get('/cashier/history', [CashierController::class, 'history'])->name('cashier.history');
    Route::get('/cashier/history/{sale}', [CashierController::class, 'show'])->name('cashier.show');

    Route::middleware('role:admin')->group(function (): void {
        Route::resource('categories', CategoryController::class)->except(['show', 'destroy']);
        Route::patch('/categories/{category}/status', [CategoryController::class, 'toggleStatus'])
            ->name('categories.status');

        Route::resource('products', ProductController::class)->except(['show', 'destroy']);
        Route::patch('/products/{product}/status', [ProductController::class, 'toggleStatus'])
            ->name('products.status');

        Route::resource('suppliers', SupplierController::class)->except(['show', 'destroy']);
        Route::patch('/suppliers/{supplier}/status', [SupplierController::class, 'toggleStatus'])
            ->name('suppliers.status');

        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
        Route::get('/purchases/{purchase}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
        Route::put('/purchases/{purchase}', [PurchaseController::class, 'update'])->name('purchases.update');
        Route::post('/purchases/{purchase}/post', [PurchaseController::class, 'post'])->name('purchases.post');
        Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
        Route::post('/purchases/{purchase}/payments', [PurchaseController::class, 'storePayment'])
            ->name('purchases.payments.store');
        Route::post('/purchases/{purchase}/payments/{payment}/reverse', [PurchaseController::class, 'reversePayment'])
            ->name('purchases.payments.reverse');

        Route::post('/sales/{sale}/void', [CashierController::class, 'void'])->name('sales.void');

        Route::get('/production', [ProductionController::class, 'index'])->name('production.index');
        Route::get('/production/create', [ProductionController::class, 'create'])->name('production.create');
        Route::post('/production', [ProductionController::class, 'store'])->name('production.store');
        Route::get('/production/{productionBatch}', [ProductionController::class, 'show'])->name('production.show');
        Route::post('/production/{productionBatch}/reverse', [ProductionController::class, 'reverse'])
            ->name('production.reverse');

        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expenses/{expense}/void', [ExpenseController::class, 'void'])->name('expenses.void');

        Route::get('/expense-categories', [ExpenseCategoryController::class, 'index'])
            ->name('expense-categories.index');
        Route::post('/expense-categories', [ExpenseCategoryController::class, 'store'])
            ->name('expense-categories.store');
        Route::put('/expense-categories/{expenseCategory}', [ExpenseCategoryController::class, 'update'])
            ->name('expense-categories.update');
        Route::patch('/expense-categories/{expenseCategory}/status', [ExpenseCategoryController::class, 'toggleStatus'])
            ->name('expense-categories.status');

        Route::get('/cash-sessions', [CashSessionController::class, 'index'])->name('cash-sessions.index');
        Route::post('/cash-sessions', [CashSessionController::class, 'store'])->name('cash-sessions.store');
        Route::post('/cash-sessions/{cashSession}/close', [CashSessionController::class, 'close'])
            ->name('cash-sessions.close');

        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/sales/export', [ReportController::class, 'exportSales'])
            ->name('reports.sales.export');
        Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
        Route::get('/reports/purchases', [ReportController::class, 'purchases'])->name('reports.purchases');
        Route::get('/reports/finance', [ReportController::class, 'finance'])->name('reports.finance');
        Route::get('/reports/finance/export', [ReportController::class, 'exportFinance'])
            ->name('reports.finance.export');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])
            ->name('users.status');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])
            ->name('activity-logs.index');
    });

    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');

    Route::get('/inventory/reconcile', [InventoryController::class, 'reconcile'])
        ->middleware('role:admin')
        ->name('inventory.reconcile');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/inventory/ingredients/create', [IngredientController::class, 'create'])
            ->name('ingredients.create');
        Route::post('/inventory/ingredients', [IngredientController::class, 'store'])
            ->name('ingredients.store');
        Route::get('/inventory/ingredients/{stockItem}/edit', [IngredientController::class, 'edit'])
            ->name('ingredients.edit');
        Route::put('/inventory/ingredients/{stockItem}', [IngredientController::class, 'update'])
            ->name('ingredients.update');

        Route::post('/inventory/{stockItem}/units', [StockItemUnitController::class, 'store'])
            ->name('inventory.units.store');
        Route::post('/inventory/{stockItem}/opening', [InventoryController::class, 'opening'])
            ->name('inventory.opening.store');
        Route::post('/inventory/{stockItem}/adjustments', [InventoryController::class, 'adjust'])
            ->name('inventory.adjustments.store');
        Route::post('/inventory/consumptions', [InventoryController::class, 'consume'])
            ->name('inventory.consumptions.store');
    });

    Route::get('/inventory/{stockItem}', [InventoryController::class, 'show'])
        ->name('inventory.show');
});
