<?php

namespace App\Services;

use App\Enums\ProductTrackingMode;
use App\Enums\StockItemType;
use App\Models\Product;
use App\Models\StockItem;
use App\Models\StockItemUnit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    public function __construct(private ActivityLogService $activityLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Product
    {
        return DB::transaction(function () use ($actor, $data): Product {
            $mode = ProductTrackingMode::from($data['stock_tracking_mode']);
            $imagePath = $this->storeImage($data['image'] ?? null);

            try {
                $stockItem = $mode->requiresStockItem()
                    ? $this->createStockItem($data)
                    : null;

                $product = Product::create([
                    'category_id' => $data['category_id'],
                    'stock_item_id' => $stockItem?->getKey(),
                    'sku' => $data['sku'] ?? null,
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'selling_price' => $data['selling_price'],
                    'image_path' => $imagePath,
                    'stock_tracking_mode' => $mode,
                    'is_active' => true,
                    'is_available' => $data['is_available'] ?? true,
                ]);
            } catch (\Throwable $exception) {
                if ($imagePath !== null) {
                    Storage::disk('public')->delete($imagePath);
                }

                throw $exception;
            }

            $this->activityLog->record(
                'product.created',
                "Produk {$product->name} dibuat.",
                $actor,
                $product,
                ['stock_tracking_mode' => $mode->value],
            );

            return $product;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Product $product, array $data): Product
    {
        return DB::transaction(function () use ($actor, $product, $data): Product {
            $mode = ProductTrackingMode::from($data['stock_tracking_mode']);
            $newImagePath = $this->storeImage($data['image'] ?? null);
            $oldImagePath = $product->image_path;

            try {
                if ($mode->requiresStockItem()) {
                    $stockItem = $this->syncStockItem($product, $data);

                    if ($product->stock_item_id !== $stockItem->getKey()) {
                        $product->stockItem()->associate($stockItem);
                    }
                } else {
                    $product->stockItem()->dissociate();
                }

                $product->fill([
                    'category_id' => $data['category_id'],
                    'sku' => $data['sku'] ?? null,
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'selling_price' => $data['selling_price'],
                    'stock_tracking_mode' => $mode,
                    'is_available' => $data['is_available'] ?? true,
                ]);

                if ($newImagePath !== null) {
                    $product->image_path = $newImagePath;
                }

                $product->save();
            } catch (\Throwable $exception) {
                if ($newImagePath !== null) {
                    Storage::disk('public')->delete($newImagePath);
                }

                throw $exception;
            }

            if ($newImagePath !== null && $oldImagePath !== null) {
                Storage::disk('public')->delete($oldImagePath);
            }

            $this->activityLog->record(
                'product.updated',
                "Produk {$product->name} diperbarui.",
                $actor,
                $product,
                ['stock_tracking_mode' => $mode->value],
            );

            return $product->refresh();
        });
    }

    public function toggleStatus(User $actor, Product $product): Product
    {
        return DB::transaction(function () use ($actor, $product): Product {
            $product->update(['is_active' => ! $product->is_active]);

            if (! $product->is_active) {
                $product->update(['is_available' => false]);
            }

            $action = $product->is_active ? 'product.activated' : 'product.archived';
            $description = $product->is_active
                ? "Produk {$product->name} diaktifkan."
                : "Produk {$product->name} diarsipkan.";

            $this->activityLog->record($action, $description, $actor, $product);

            return $product->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createStockItem(array $data): StockItem
    {
        $baseUnit = (string) $data['base_unit'];

        $stockItem = StockItem::create([
            'name' => $data['name'],
            'type' => StockItemType::Product,
            'base_unit' => $baseUnit,
            'current_stock' => 0,
            'minimum_stock' => $data['minimum_stock'] ?? 0,
            'average_unit_cost' => null,
            'is_active' => true,
        ]);

        StockItemUnit::create([
            'stock_item_id' => $stockItem->getKey(),
            'unit_code' => $baseUnit,
            'unit_label' => $baseUnit,
            'conversion_factor_to_base' => 1,
            'is_base_unit' => true,
            'is_active' => true,
        ]);

        return $stockItem;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncStockItem(Product $product, array $data): StockItem
    {
        $stockItem = $product->stockItem;

        if ($stockItem === null || $stockItem->type !== StockItemType::Product) {
            return $this->createStockItem($data);
        }

        $baseUnit = (string) $data['base_unit'];

        $stockItem->update([
            'name' => $data['name'],
            'base_unit' => $baseUnit,
            'minimum_stock' => $data['minimum_stock'] ?? 0,
        ]);

        $baseUnitRecord = $stockItem->units()->where('is_base_unit', true)->first();

        if ($baseUnitRecord === null) {
            StockItemUnit::create([
                'stock_item_id' => $stockItem->getKey(),
                'unit_code' => $baseUnit,
                'unit_label' => $baseUnit,
                'conversion_factor_to_base' => 1,
                'is_base_unit' => true,
                'is_active' => true,
            ]);
        } else {
            $baseUnitRecord->update([
                'unit_code' => $baseUnit,
                'unit_label' => $baseUnit,
                'conversion_factor_to_base' => 1,
                'is_active' => true,
            ]);
        }

        return $stockItem;
    }

    private function storeImage(mixed $image): ?string
    {
        if (! $image instanceof UploadedFile) {
            return null;
        }

        return $image->store('products', 'public');
    }
}
