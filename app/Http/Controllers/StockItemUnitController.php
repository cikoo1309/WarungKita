<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockItemUnitRequest;
use App\Models\StockItem;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;

class StockItemUnitController extends Controller
{
    public function store(
        StoreStockItemUnitRequest $request,
        StockItem $stockItem,
        InventoryService $inventory,
    ): RedirectResponse {
        $unit = $inventory->addUnit($request->user(), $stockItem, $request->validated());

        return redirect()
            ->route('inventory.show', $stockItem)
            ->with('success', "Satuan {$unit->unit_label} berhasil ditambahkan.");
    }
}
