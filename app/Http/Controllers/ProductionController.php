<?php

namespace App\Http\Controllers;

use App\Enums\ProductionStatus;
use App\Enums\ProductTrackingMode;
use App\Enums\StockItemType;
use App\Http\Requests\ReverseProductionRequest;
use App\Http\Requests\StoreProductionRequest;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\StockItem;
use App\Services\ProductionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $batches = ProductionBatch::query()
            ->with(['product:id,name', 'outputStockItem:id,name,base_unit', 'user:id,name'])
            ->when($search !== '', fn ($query) => $query->whereHas(
                'product',
                fn ($query) => $query->where('name', 'like', "%{$search}%"),
            ))
            ->orderByDesc('produced_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $monthStart = now($this->businessTimezone())->startOfMonth()->utc();

        $stats = [
            'posted' => ProductionBatch::query()->where('status', ProductionStatus::Posted)->count(),
            'reversed' => ProductionBatch::query()->where('status', ProductionStatus::Reversed)->count(),
            'month' => ProductionBatch::query()->where('produced_at', '>=', $monthStart)->count(),
        ];

        return view('production.index', compact('batches', 'stats', 'search'));
    }

    public function create(): View
    {
        return view('production.create', [
            'products' => $this->finishedProducts(),
            'ingredients' => $this->activeIngredients(),
            'defaultProducedAt' => now($this->businessTimezone())->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(StoreProductionRequest $request, ProductionService $production): RedirectResponse
    {
        $batch = $production->create($request->user(), $request->validated());

        return redirect()
            ->route('production.show', $batch)
            ->with('success', "Produksi {$batch->product->name} berhasil dicatat.");
    }

    public function show(ProductionBatch $productionBatch): View
    {
        $productionBatch->load([
            'product:id,name,sku,stock_tracking_mode',
            'outputStockItem:id,name,base_unit',
            'user:id,name',
            'reversedBy:id,name',
            'consumptions.ingredient:id,name,base_unit',
        ]);

        return view('production.show', [
            'batch' => $productionBatch,
        ]);
    }

    public function reverse(
        ReverseProductionRequest $request,
        ProductionBatch $productionBatch,
        ProductionService $production,
    ): RedirectResponse {
        $production->reverse($request->user(), $productionBatch, $request->validated('reason'));

        return redirect()
            ->route('production.show', $productionBatch)
            ->with('success', 'Produksi berhasil dibalik.');
    }

    /**
     * @return Collection<int, Product>
     */
    private function finishedProducts(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->where('stock_tracking_mode', ProductTrackingMode::FinishedStock)
            ->whereNotNull('stock_item_id')
            ->with('stockItem:id,name,base_unit')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, StockItem>
     */
    private function activeIngredients(): Collection
    {
        return StockItem::query()
            ->where('type', StockItemType::Ingredient)
            ->where('is_active', true)
            ->with(['units' => fn ($query) => $query
                ->where('is_active', true)
                ->orderByDesc('is_base_unit')
                ->orderBy('unit_label')])
            ->orderBy('name')
            ->get();
    }

    private function businessTimezone(): string
    {
        return (string) config('dapurkita.business_timezone');
    }
}
