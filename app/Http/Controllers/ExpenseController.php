<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\VoidExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\ExpenseService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to, $preset] = $this->period($request);
        $categoryId = $request->integer('category');
        $method = PaymentMethod::tryFrom($request->string('method')->toString());
        $status = ExpenseStatus::tryFrom($request->string('status')->toString());
        $search = $request->string('q')->trim()->toString();

        $expenses = Expense::query()
            ->with(['category:id,name', 'user:id,name', 'voidedBy:id,name', 'cashSession:id'])
            ->whereBetween('expense_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($categoryId > 0, fn ($query) => $query->where('expense_category_id', $categoryId))
            ->when($method !== null, fn ($query) => $query->where('payment_method', $method))
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where('description', 'like', "%{$search}%"))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $periodExpenses = Expense::query()
            ->whereBetween('expense_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get(['amount', 'payment_method', 'status']);

        $total = '0.00';
        $cashTotal = '0.00';
        $voidCount = 0;

        foreach ($periodExpenses as $expense) {
            if ($expense->status === ExpenseStatus::Posted) {
                $total = bcadd($total, (string) $expense->amount, 2);

                if ($expense->payment_method === PaymentMethod::Cash) {
                    $cashTotal = bcadd($cashTotal, (string) $expense->amount, 2);
                }
            } else {
                $voidCount++;
            }
        }

        return view('expenses.index', [
            'expenses' => $expenses,
            'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'allCategories' => ExpenseCategory::query()->orderBy('name')->get(),
            'methods' => PaymentMethod::cases(),
            'stats' => [
                'total' => $total,
                'cash' => $cashTotal,
                'count' => $expenses->total(),
                'void' => $voidCount,
            ],
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'preset' => $preset,
            'categoryId' => $categoryId,
            'method' => $method?->value,
            'status' => $status?->value,
            'search' => $search,
            'defaultExpenseDate' => now((string) config('dapurkita.business_timezone'))->toDateString(),
            'defaultPaidAt' => now((string) config('dapurkita.business_timezone'))->format('Y-m-d\TH:i'),
            'cashSessionsEnabled' => (bool) config('dapurkita.features.cash_sessions'),
        ]);
    }

    public function store(StoreExpenseRequest $request, ExpenseService $expenses): RedirectResponse
    {
        $expense = $expenses->create($request->user(), $request->validated());

        return redirect()
            ->route('expenses.index')
            ->with('success', "Pengeluaran {$expense->description} berhasil dicatat.");
    }

    public function void(
        VoidExpenseRequest $request,
        Expense $expense,
        ExpenseService $expenses,
    ): RedirectResponse {
        $expenses->void($request->user(), $expense, $request->validated('reason'));

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Pengeluaran berhasil dibatalkan.');
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function period(Request $request): array
    {
        $request->validate([
            'period' => ['nullable', Rule::in(['today', 'yesterday', '7days', 'last_month', 'this_month'])],
            'from' => ['nullable', 'date', 'required_with:to'],
            'to' => ['nullable', 'date', 'required_with:from', 'after_or_equal:from'],
        ]);

        $timezone = (string) config('dapurkita.business_timezone');
        $now = Carbon::now($timezone);
        $preset = $request->string('period')->toString() ?: 'this_month';

        if ($request->filled('from') && $request->filled('to')) {
            $from = Carbon::parse($request->string('from')->toString(), $timezone)->startOfDay();
            $to = Carbon::parse($request->string('to')->toString(), $timezone)->endOfDay();
            $preset = 'custom';
        } else {
            [$from, $to] = match ($preset) {
                'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
                'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
                '7days' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
                'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
                default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            };
        }

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to, $preset];
    }
}
