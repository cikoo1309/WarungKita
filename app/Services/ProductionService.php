<?php

namespace App\Services;

use App\Enums\CostStatus;
use App\Enums\ProductionStatus;
use App\Enums\ProductTrackingMode;
use App\Enums\StockItemType;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\StockItem;
use App\Models\StockItemUnit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionService
{
    public function __construct(
        private InventoryService $inventory,
        private ActivityLogService $activityLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): ProductionBatch
    {
        return DB::transaction(function () use ($actor, $data): ProductionBatch {
            $quantityProduced = $this->normalizeDecimal(
                $data['quantity_produced'] ?? null,
                4,
                'quantity_produced',
            );

            if (bccomp($quantityProduced, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    'quantity_produced' => 'Jumlah hasil produksi harus lebih dari nol.',
                ]);
            }

            $product = Product::query()
                ->whereKey($data['product_id'] ?? null)
                ->lockForUpdate()
                ->first();

            if ($product === null || ! $product->is_active) {
                throw ValidationException::withMessages([
                    'product_id' => 'Produk hasil produksi tidak aktif atau tidak ditemukan.',
                ]);
            }

            if ($product->stock_tracking_mode !== ProductTrackingMode::FinishedStock) {
                throw ValidationException::withMessages([
                    'product_id' => 'Produk harus menggunakan mode stok produk jadi.',
                ]);
            }

            $outputStockItem = StockItem::query()
                ->whereKey($product->stock_item_id)
                ->lockForUpdate()
                ->first();

            if ($outputStockItem === null || $outputStockItem->type !== StockItemType::Product) {
                throw ValidationException::withMessages([
                    'product_id' => 'Produk belum memiliki stok produk jadi yang valid.',
                ]);
            }

            if (! $outputStockItem->is_active) {
                throw ValidationException::withMessages([
                    'product_id' => 'Stok produk jadi tidak aktif.',
                ]);
            }

            [$consumptionRows, $ingredientItems] = $this->buildConsumptions($data['consumptions'] ?? null);

            $knownCost = '0.00';
            $hasUnknownCost = false;

            foreach ($consumptionRows as $row) {
                if ($row['line_cost'] === null) {
                    $hasUnknownCost = true;

                    continue;
                }

                $knownCost = bcadd($knownCost, $row['line_cost'], 2);
            }

            if ($hasUnknownCost) {
                $costStatus = CostStatus::Unknown;
                $totalMaterialCost = bccomp($knownCost, '0', 2) > 0 ? $knownCost : null;
                $estimatedUnitCost = null;
            } else {
                $costStatus = CostStatus::Estimated;
                $totalMaterialCost = $knownCost;
                $estimatedUnitCost = bccomp($quantityProduced, '0', 4) > 0
                    ? bcdiv($knownCost, $quantityProduced, 6)
                    : null;
            }

            $oldOutputStock = $this->normalizeDecimal($outputStockItem->current_stock, 4);
            $oldOutputAverageCost = $outputStockItem->average_unit_cost === null
                ? null
                : $this->normalizeDecimal($outputStockItem->average_unit_cost, 6);

            $batch = ProductionBatch::create([
                'product_id' => $product->getKey(),
                'output_stock_item_id' => $outputStockItem->getKey(),
                'user_id' => $actor->getKey(),
                'quantity_produced' => $quantityProduced,
                'status' => ProductionStatus::Posted,
                'produced_at' => $this->toUtc($data['produced_at'] ?? now()),
                'total_material_cost' => $totalMaterialCost,
                'estimated_unit_cost' => $estimatedUnitCost,
                'cost_status' => $costStatus,
                'notes' => $this->nullableString($data['notes'] ?? null),
            ]);

            $batch->consumptions()->createMany($consumptionRows);

            foreach ($consumptionRows as $index => $row) {
                $this->inventory->recordProductionInput(
                    $actor,
                    $ingredientItems[$index],
                    $row['base_quantity'],
                    $row['unit_cost_snapshot'],
                    $batch,
                );
            }

            $this->inventory->recordProductionOutput(
                $actor,
                $outputStockItem,
                $quantityProduced,
                $estimatedUnitCost,
                $batch,
            );

            if ($estimatedUnitCost !== null) {
                $outputStockItem->update([
                    'average_unit_cost' => $this->weightedAverageCost(
                        $oldOutputStock,
                        $oldOutputAverageCost,
                        $quantityProduced,
                        $estimatedUnitCost,
                    ),
                ]);
            }

            $this->activityLog->record(
                'production.created',
                "Produksi {$product->name} sebanyak {$quantityProduced} dicatat.",
                $actor,
                $batch,
                [
                    'quantity_produced' => $quantityProduced,
                    'cost_status' => $costStatus->value,
                    'total_material_cost' => $totalMaterialCost,
                ],
            );

            return $batch->refresh();
        });
    }

    public function reverse(User $actor, ProductionBatch $batch, string $reason): ProductionBatch
    {
        return DB::transaction(function () use ($actor, $batch, $reason): ProductionBatch {
            $locked = ProductionBatch::query()
                ->whereKey($batch->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== ProductionStatus::Posted) {
                throw ValidationException::withMessages([
                    'production' => 'Batch produksi ini tidak dapat dibalik.',
                ]);
            }

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'Alasan pembalik wajib diisi.',
                ]);
            }

            $quantityProduced = $this->normalizeDecimal($locked->quantity_produced, 4);

            $outputStockItem = StockItem::query()
                ->whereKey($locked->output_stock_item_id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentStock = $this->normalizeDecimal($outputStockItem->current_stock, 4);

            if (bccomp($currentStock, $quantityProduced, 4) < 0) {
                throw ValidationException::withMessages([
                    'production' => 'Stok hasil produksi tidak mencukupi untuk dibalik. Periksa penjualan atau pemakaian terkait.',
                ]);
            }

            $unitCost = $locked->estimated_unit_cost === null
                ? null
                : $this->normalizeDecimal($locked->estimated_unit_cost, 6);

            if ($unitCost !== null) {
                $currentAverageCost = $outputStockItem->average_unit_cost === null
                    ? null
                    : $this->normalizeDecimal($outputStockItem->average_unit_cost, 6);

                $outputStockItem->update([
                    'average_unit_cost' => $this->remainingAverageCost(
                        $currentStock,
                        $currentAverageCost,
                        $quantityProduced,
                        $unitCost,
                    ),
                ]);
            }

            $this->inventory->recordProductionReversal(
                $actor,
                $outputStockItem,
                bcmul($quantityProduced, '-1', 4),
                $unitCost,
                $locked,
                $reason,
            );

            foreach ($locked->consumptions()->orderBy('id')->get() as $consumption) {
                $ingredient = StockItem::query()
                    ->whereKey($consumption->ingredient_stock_item_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->inventory->recordProductionReversal(
                    $actor,
                    $ingredient,
                    $consumption->base_quantity,
                    $consumption->unit_cost_snapshot,
                    $locked,
                    $reason,
                );
            }

            $locked->update([
                'status' => ProductionStatus::Reversed,
                'reversed_at' => now(),
                'reversed_by' => $actor->getKey(),
                'reversal_reason' => $reason,
            ]);

            $this->activityLog->record(
                'production.reversed',
                "Produksi #{$locked->getKey()} dibalik.",
                $actor,
                $locked,
                ['reason' => $reason],
            );

            return $locked->refresh();
        });
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, StockItem>}
     */
    private function buildConsumptions(mixed $consumptions): array
    {
        if (! is_array($consumptions) || $consumptions === []) {
            throw ValidationException::withMessages([
                'consumptions' => 'Produksi harus memiliki minimal satu bahan.',
            ]);
        }

        $rows = [];
        $ingredients = [];

        foreach (array_values($consumptions) as $index => $consumption) {
            if (! is_array($consumption)) {
                throw ValidationException::withMessages([
                    "consumptions.{$index}.stock_item_id" => 'Bahan produksi tidak valid.',
                ]);
            }

            $stockItem = StockItem::query()
                ->whereKey($consumption['stock_item_id'] ?? null)
                ->lockForUpdate()
                ->first();

            if ($stockItem === null || ! $stockItem->is_active || $stockItem->type !== StockItemType::Ingredient) {
                throw ValidationException::withMessages([
                    "consumptions.{$index}.stock_item_id" => 'Bahan tidak aktif atau tidak ditemukan.',
                ]);
            }

            $unitCode = trim((string) ($consumption['unit_code'] ?? $stockItem->base_unit));
            $unit = $this->resolveUnit($stockItem, $unitCode);

            if ($unit === null) {
                throw ValidationException::withMessages([
                    "consumptions.{$index}.unit_code" => 'Satuan tidak dikenal untuk bahan ini.',
                ]);
            }

            $inputQuantity = $this->normalizeDecimal(
                $consumption['quantity'] ?? null,
                4,
                "consumptions.{$index}.quantity",
            );

            if (bccomp($inputQuantity, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    "consumptions.{$index}.quantity" => 'Jumlah bahan harus lebih dari nol.',
                ]);
            }

            $factor = $this->normalizeDecimal($unit->conversion_factor_to_base, 4);

            if (bccomp($factor, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    "consumptions.{$index}.unit_code" => 'Faktor konversi satuan tidak valid.',
                ]);
            }

            $baseQuantity = bcmul($inputQuantity, $factor, 4);
            $unitCost = $stockItem->average_unit_cost === null
                ? null
                : $this->normalizeDecimal($stockItem->average_unit_cost, 6);
            $lineCost = $unitCost === null
                ? null
                : $this->roundMoney(bcmul($baseQuantity, $unitCost, 8));

            $rows[] = [
                'ingredient_stock_item_id' => $stockItem->getKey(),
                'input_quantity' => $inputQuantity,
                'input_unit_code' => $unitCode,
                'conversion_factor_to_base' => $factor,
                'base_quantity' => $baseQuantity,
                'unit_cost_snapshot' => $unitCost,
                'line_cost' => $lineCost,
            ];

            $ingredients[] = $stockItem;
        }

        return [$rows, $ingredients];
    }

    private function resolveUnit(StockItem $stockItem, string $unitCode): ?StockItemUnit
    {
        if ($unitCode === $stockItem->base_unit) {
            return new StockItemUnit([
                'stock_item_id' => $stockItem->getKey(),
                'unit_code' => $stockItem->base_unit,
                'unit_label' => $stockItem->base_unit,
                'conversion_factor_to_base' => 1,
                'is_base_unit' => true,
                'is_active' => true,
            ]);
        }

        return $stockItem->units()
            ->where('unit_code', $unitCode)
            ->where('is_active', true)
            ->first();
    }

    private function weightedAverageCost(
        string $currentStock,
        ?string $currentAverage,
        string $incomingQuantity,
        string $incomingUnitCost,
    ): ?string {
        if (bccomp($currentStock, '0', 4) === 0) {
            return $incomingUnitCost;
        }

        if ($currentAverage === null) {
            return null;
        }

        $newStock = bcadd($currentStock, $incomingQuantity, 4);

        if (bccomp($newStock, '0', 4) === 0) {
            return null;
        }

        $totalValue = bcadd(
            bcmul($currentStock, $currentAverage, 6),
            bcmul($incomingQuantity, $incomingUnitCost, 6),
            6,
        );

        return bcdiv($totalValue, $newStock, 6);
    }

    private function remainingAverageCost(
        string $currentStock,
        ?string $currentAverage,
        string $removedQuantity,
        string $removedUnitCost,
    ): ?string {
        if ($currentAverage === null) {
            return null;
        }

        $remainingStock = bcsub($currentStock, $removedQuantity, 4);

        if (bccomp($remainingStock, '0', 4) <= 0) {
            return null;
        }

        $remainingValue = bcsub(
            bcmul($currentStock, $currentAverage, 6),
            bcmul($removedQuantity, $removedUnitCost, 6),
            6,
        );

        if (bccomp($remainingValue, '0', 6) < 0) {
            return null;
        }

        return bcdiv($remainingValue, $remainingStock, 6);
    }

    private function toUtc(mixed $value): Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->utc();
        }

        $timezone = (string) config('dapurkita.business_timezone');

        return Carbon::parse((string) $value, $timezone)->utc();
    }

    private function normalizeDecimal(mixed $value, int $scale, string $field = 'quantity'): string
    {
        if ($value === null) {
            return bcadd('0', '0', $scale);
        }

        $raw = trim((string) $value);

        if ($raw === '') {
            return bcadd('0', '0', $scale);
        }

        if (stripos($raw, 'e') !== false) {
            $raw = number_format((float) $raw, $scale, '.', '');
        }

        if (preg_match('/^[+-]?\d+(\.\d+)?$/', $raw) !== 1) {
            throw ValidationException::withMessages([
                $field => 'Nilai numerik tidak valid.',
            ]);
        }

        return bcadd($raw, '0', $scale);
    }

    private function roundMoney(string $value): string
    {
        $adjustment = bccomp($value, '0', 8) < 0 ? '-0.005' : '0.005';

        return bcadd($value, $adjustment, 2);
    }

    private function nullableString(mixed $value): ?string
    {
        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
