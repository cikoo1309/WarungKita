<?php

namespace App\Http\Controllers;

use App\Enums\StockItemType;
use App\Http\Requests\StoreIngredientRequest;
use App\Http\Requests\UpdateIngredientRequest;
use App\Models\StockItem;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class IngredientController extends Controller
{
    public function create(): View
    {
        return view('inventory.ingredients.create');
    }

    public function store(StoreIngredientRequest $request, InventoryService $inventory): RedirectResponse
    {
        $stockItem = $inventory->createIngredient($request->user(), $request->validated());

        return redirect()
            ->route('inventory.show', $stockItem)
            ->with('success', "Bahan {$stockItem->name} berhasil ditambahkan.");
    }

    public function edit(StockItem $stockItem): View
    {
        $this->ensureIngredient($stockItem);

        return view('inventory.ingredients.edit', compact('stockItem'));
    }

    public function update(
        UpdateIngredientRequest $request,
        StockItem $stockItem,
        InventoryService $inventory,
    ): RedirectResponse {
        $this->ensureIngredient($stockItem);

        $inventory->updateIngredient($request->user(), $stockItem, $request->validated());

        return redirect()
            ->route('inventory.show', $stockItem)
            ->with('success', "Bahan {$stockItem->name} berhasil diperbarui.");
    }

    private function ensureIngredient(StockItem $stockItem): void
    {
        abort_unless($stockItem->type === StockItemType::Ingredient, 404);
    }
}
