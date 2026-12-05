<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseCategoryRequest;
use App\Http\Requests\UpdateExpenseCategoryRequest;
use App\Models\ExpenseCategory;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseCategoryController extends Controller
{
    public function index(): View
    {
        $categories = ExpenseCategory::query()
            ->withCount('expenses')
            ->orderBy('name')
            ->get();

        return view('expenses.categories', compact('categories'));
    }

    public function store(StoreExpenseCategoryRequest $request, ExpenseService $expenses): RedirectResponse
    {
        $expenses->createCategory($request->user(), $request->validated('name'));

        return redirect()
            ->route('expense-categories.index')
            ->with('success', 'Kategori pengeluaran berhasil dibuat.');
    }

    public function update(
        UpdateExpenseCategoryRequest $request,
        ExpenseCategory $expenseCategory,
        ExpenseService $expenses,
    ): RedirectResponse {
        $expenses->updateCategory(
            $request->user(),
            $expenseCategory,
            $request->validated('name'),
            $expenseCategory->is_active,
        );

        return redirect()
            ->route('expense-categories.index')
            ->with('success', 'Kategori pengeluaran berhasil diperbarui.');
    }

    public function toggleStatus(
        Request $request,
        ExpenseCategory $expenseCategory,
        ExpenseService $expenses,
    ): RedirectResponse {
        $expenses->toggleCategory($request->user(), $expenseCategory);

        return redirect()
            ->route('expense-categories.index')
            ->with('success', 'Status kategori pengeluaran berhasil diubah.');
    }
}
