<?php

namespace App\Http\Controllers;

use App\Enums\StockAdjustmentReason;
use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\ConsumeStockRequest;
use App\Http\Requests\OpenStockBalanceRequest;
use App\Models\StockItem;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $stockItems = StockItem::query()
            ->with('product:id,stock_item_id,name')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $activeItems = StockItem::query()->where('is_active', true);

        $stats = [
            'total' => (clone $activeItems)->count(),
            'low' => (clone $activeItems)
                ->where('minimum_stock', '>', 0)
                ->whereColumn('current_stock', '<=', 'minimum_stock')
                ->count(),
            'out' => (clone $activeItems)->where('current_stock', '<=', 0)->count(),
        ];

        return view('inventory.index', compact('stockItems', 'stats', 'search'));
    }

    public function show(StockItem $stockItem): View
    {
        $stockItem->load([
            'product:id,stock_item_id,name',
            'units' => fn ($query) => $query->orderByDesc('is_base_unit')->orderBy('unit_label'),
            'movements' => fn ($query) => $query
                ->with('user:id,name')
                ->orderByDesc('id')
                ->limit(50),
        ]);
        $stockItem->loadCount('movements');

        return view('inventory.show', compact('stockItem'));
    }

    public function opening(
        OpenStockBalanceRequest $request,
        StockItem $stockItem,
        InventoryService $inventory,
    ): RedirectResponse {
        $inventory->openingBalance(
            $request->user(),
            $stockItem,
            $request->validated('quantity'),
            $request->validated('unit_code'),
            $request->validated('unit_cost'),
            $request->validated('notes'),
        );

        return redirect()
            ->route('inventory.show', $stockItem)
            ->with('success', "Saldo awal {$stockItem->name} berhasil dicatat.");
    }

    public function adjust(
        AdjustStockRequest $request,
        StockItem $stockItem,
        InventoryService $inventory,
    ): RedirectResponse {
        $quantity = (string) $request->validated('quantity');
        $delta = $request->validated('direction') === 'out' ? '-'.$quantity : $quantity;

        $inventory->adjust(
            $request->user(),
            $stockItem,
            $delta,
            StockAdjustmentReason::from($request->validated('reason_code')),
            $request->validated('unit_code'),
            $request->validated('notes'),
        );

        return redirect()
            ->route('inventory.show', $stockItem)
            ->with('success', "Penyesuaian stok {$stockItem->name} berhasil dicatat.");
    }

    public function consume(
        ConsumeStockRequest $request,
        InventoryService $inventory,
    ): RedirectResponse {
        $stockItem = StockItem::query()->findOrFail($request->integer('stock_item_id'));

        $inventory->consume(
            $request->user(),
            $stockItem,
            $request->validated('quantity'),
            $request->validated('unit_code'),
            $request->validated('notes'),
        );

        return redirect()
            ->route('inventory.show', $stockItem)
            ->with('success', "Konsumsi stok {$stockItem->name} berhasil dicatat.");
    }

    public function reconcile(InventoryService $inventory): View
    {
        $rows = $inventory->reconcile();
        $mismatchCount = $rows->where('is_consistent', false)->count();

        return view('inventory.reconcile', compact('rows', 'mismatchCount'));
    }
}
