<?php

namespace App\Http\Controllers;

use App\Enums\PaymentConfirmationStatus;
use App\Enums\SaleStatus;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\VoidSaleRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\CashSessionService;
use App\Services\SalesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashierController extends Controller
{
    public function index(CashSessionService $cashSessions): View
    {
        $products = Product::query()
            ->where('is_active', true)
            ->where('is_available', true)
            ->with([
                'category:id,name',
                'stockItem:id,name,base_unit,current_stock,type',
            ])
            ->orderBy('name')
            ->get();

        $categories = Category::query()
            ->whereHas('products', fn ($query) => $query
                ->where('is_active', true)
                ->where('is_available', true))
            ->orderBy('name')
            ->get(['id', 'name']);

        $productData = $products->map(fn (Product $product): array => [
            'id' => $product->getKey(),
            'name' => $product->name,
            'sku' => $product->sku,
            'price' => (string) $product->selling_price,
            'category_id' => $product->category_id,
            'category' => $product->category?->name,
            'mode' => $product->stock_tracking_mode->value,
            'stock' => $product->stockItem === null ? null : (string) $product->stockItem->current_stock,
            'unit' => $product->stockItem?->base_unit,
        ])->values();

        return view('cashier.index', [
            'products' => $products,
            'productData' => $productData,
            'categories' => $categories,
            'idempotencyKey' => (string) Str::uuid(),
            'businessTimezone' => $this->businessTimezone(),
            'cashSessionRequired' => $cashSessions->isEnabled(),
            'cashSessionActive' => $cashSessions->active() !== null,
        ]);
    }

    public function checkout(StoreSaleRequest $request, SalesService $sales): RedirectResponse
    {
        $sale = $sales->checkout($request->user(), $request->validated());

        return redirect()
            ->route('cashier.show', $sale)
            ->with('success', "Transaksi {$sale->invoice_number} berhasil disimpan.")
            ->with('clear_cart', true);
    }

    public function history(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(SaleStatus::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'cashier_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $search = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? null;
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $cashierId = $user->isAdmin() ? ($filters['cashier_id'] ?? null) : $user->getKey();

        $query = Sale::query()
            ->with(['user:id,name'])
            ->withCount('items')
            ->withSum([
                'payments as confirmed_paid_amount' => fn ($query) => $query
                    ->where('confirmation_status', PaymentConfirmationStatus::Confirmed),
            ], 'amount')
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->getKey()))
            ->when($cashierId !== null, fn ($query) => $query->where('user_id', $cashierId))
            ->when($search !== '', fn ($query) => $query->where('invoice_number', 'like', "%{$search}%"))
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($from !== null, fn ($query) => $query->where('sold_at', '>=', $this->startOfDayUtc($from)))
            ->when($to !== null, fn ($query) => $query->where('sold_at', '<=', $this->endOfDayUtc($to)))
            ->orderByDesc('sold_at')
            ->orderByDesc('id');

        $sales = $query->paginate(10)->withQueryString();

        $todayStart = now($this->businessTimezone())->startOfDay()->utc();
        $todayEnd = now($this->businessTimezone())->endOfDay()->utc();

        $todayQuery = Sale::query()
            ->where('status', SaleStatus::Completed)
            ->whereBetween('sold_at', [$todayStart, $todayEnd])
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->getKey()));

        $stats = [
            'today_count' => (clone $todayQuery)->count(),
            'today_total' => (string) ((clone $todayQuery)->sum('total_amount') ?? '0.00'),
        ];

        return view('cashier.history', [
            'sales' => $sales,
            'stats' => $stats,
            'search' => $search,
            'status' => $status,
            'from' => $from,
            'to' => $to,
            'cashierId' => $cashierId,
            'cashiers' => $user->isAdmin()
                ? User::query()->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function show(Request $request, Sale $sale): View
    {
        $user = $request->user();

        abort_unless($user->isAdmin() || $sale->user_id === $user->getKey(), 403);

        $sale->load([
            'user:id,name',
            'voidedBy:id,name',
            'items',
            'payments' => fn ($query) => $query
                ->with('confirmedBy:id,name')
                ->orderBy('id'),
        ]);

        return view('cashier.show', ['sale' => $sale]);
    }

    public function void(VoidSaleRequest $request, Sale $sale, SalesService $sales): RedirectResponse
    {
        $sales->void($request->user(), $sale, $request->validated('reason'));

        return redirect()
            ->route('cashier.show', $sale)
            ->with('success', "Transaksi {$sale->invoice_number} berhasil dibatalkan.");
    }

    private function startOfDayUtc(string $date): Carbon
    {
        return Carbon::parse($date, $this->businessTimezone())->startOfDay()->utc();
    }

    private function endOfDayUtc(string $date): Carbon
    {
        return Carbon::parse($date, $this->businessTimezone())->endOfDay()->utc();
    }

    private function businessTimezone(): string
    {
        return (string) config('dapurkita.business_timezone');
    }
}
