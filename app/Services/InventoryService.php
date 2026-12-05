<?php

namespace App\Services;

use App\Enums\StockAdjustmentReason;
use App\Enums\StockItemType;
use App\Enums\StockMovementType;
use App\Models\ProductionBatch;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockItem;
use App\Models\StockItemUnit;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(private ActivityLogService $activityLog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createIngredient(User $actor, array $data): StockItem
    {
        return DB::transaction(function () use ($actor, $data): StockItem {
            $baseUnit = trim((string) $data['base_unit']);

            $stockItem = StockItem::create([
                'name' => $data['name'],
                'type' => StockItemType::Ingredient,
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

            $openingStock = $this->normalizeDecimal($data['opening_stock'] ?? null, 4);

            if (bccomp($openingStock, '0', 4) < 0) {
                throw ValidationException::withMessages([
                    'opening_stock' => 'Saldo awal tidak boleh negatif.',
                ]);
            }

            if (bccomp($openingStock, '0', 4) > 0) {
                $this->applyMovement(
                    $actor,
                    $stockItem,
                    StockMovementType::OpeningBalance,
                    $openingStock,
                    null,
                    $data['opening_notes'] ?? null,
                    $data['opening_unit_cost'] ?? null,
                );
            }

            $this->activityLog->record(
                'inventory.ingredient_created',
                "Bahan {$stockItem->name} dibuat.",
                $actor,
                $stockItem,
                ['base_unit' => $baseUnit],
            );

            return $stockItem->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateIngredient(User $actor, StockItem $stockItem, array $data): StockItem
    {
        return DB::transaction(function () use ($actor, $stockItem, $data): StockItem {
            $locked = $this->lockIngredient($stockItem);

            $locked->update([
                'name' => $data['name'],
                'minimum_stock' => $data['minimum_stock'] ?? 0,
                'is_active' => (bool) ($data['is_active'] ?? $locked->is_active),
            ]);

            $this->activityLog->record(
                'inventory.ingredient_updated',
                "Bahan {$locked->name} diperbarui.",
                $actor,
                $locked,
            );

            return $locked->refresh();
        });
    }

    public function addUnit(User $actor, StockItem $stockItem, array $data): StockItemUnit
    {
        return DB::transaction(function () use ($actor, $stockItem, $data): StockItemUnit {
            $locked = StockItem::query()
                ->whereKey($stockItem->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $unitCode = trim((string) $data['unit_code']);
            $factor = $this->normalizeDecimal($data['conversion_factor_to_base'], 4);

            if (bccomp($factor, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    'conversion_factor_to_base' => 'Faktor konversi harus lebih dari nol.',
                ]);
            }

            if ($locked->units()->where('unit_code', $unitCode)->exists()) {
                throw ValidationException::withMessages([
                    'unit_code' => 'Kode satuan sudah dipakai untuk bahan ini.',
                ]);
            }

            $unit = StockItemUnit::create([
                'stock_item_id' => $locked->getKey(),
                'unit_code' => $unitCode,
                'unit_label' => trim((string) $data['unit_label']),
                'conversion_factor_to_base' => $factor,
                'is_base_unit' => false,
                'is_active' => true,
            ]);

            $this->activityLog->record(
                'inventory.unit_created',
                "Satuan {$unit->unit_label} ditambahkan ke {$locked->name}.",
                $actor,
                $locked,
                ['unit_code' => $unitCode, 'factor' => $factor],
            );

            return $unit;
        });
    }

    public function openingBalance(
        User $actor,
        StockItem $stockItem,
        mixed $quantity,
        ?string $unitCode = null,
        mixed $unitCost = null,
        ?string $notes = null,
    ): StockMovement {
        return DB::transaction(function () use ($actor, $stockItem, $quantity, $unitCode, $unitCost, $notes): StockMovement {
            $locked = $this->lockStockItem($stockItem);

            if ($locked->movements()->exists()) {
                throw ValidationException::withMessages([
                    'quantity' => 'Saldo awal hanya dapat dicatat satu kali. Gunakan penyesuaian untuk koreksi.',
                ]);
            }

            $baseQuantity = $this->toBaseQuantity($locked, $quantity, $unitCode);

            return $this->applyMovement(
                $actor,
                $locked,
                StockMovementType::OpeningBalance,
                $baseQuantity,
                null,
                $notes,
                $unitCost,
            );
        });
    }

    public function adjust(
        User $actor,
        StockItem $stockItem,
        mixed $quantityDelta,
        StockAdjustmentReason $reason,
        ?string $unitCode = null,
        ?string $notes = null,
    ): StockMovement {
        return DB::transaction(function () use ($actor, $stockItem, $quantityDelta, $reason, $unitCode, $notes): StockMovement {
            $locked = $this->lockStockItem($stockItem);

            if ($reason->requiresNotes() && trim((string) $notes) === '') {
                throw ValidationException::withMessages([
                    'notes' => 'Catatan wajib diisi untuk alasan lainnya.',
                ]);
            }

            $rawDelta = $this->normalizeDecimal($quantityDelta, 4);

            if (bccomp($rawDelta, '0', 4) === 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah penyesuaian tidak boleh nol.',
                ]);
            }

            $absoluteDelta = ltrim($rawDelta, '+-');
            $baseQuantity = $this->toBaseQuantity($locked, $absoluteDelta, $unitCode);
            $signedDelta = bccomp($rawDelta, '0', 4) < 0
                ? bcmul($baseQuantity, '-1', 4)
                : $baseQuantity;

            return $this->applyMovement(
                $actor,
                $locked,
                StockMovementType::Adjustment,
                $signedDelta,
                $reason,
                $notes,
            );
        });
    }

    public function consume(
        User $actor,
        StockItem $stockItem,
        mixed $quantity,
        ?string $unitCode = null,
        ?string $notes = null,
        ?Model $reference = null,
    ): StockMovement {
        return DB::transaction(function () use ($actor, $stockItem, $quantity, $unitCode, $notes, $reference): StockMovement {
            $locked = $this->lockStockItem($stockItem);

            if ($locked->type !== StockItemType::Ingredient) {
                throw ValidationException::withMessages([
                    'stock_item_id' => 'Konsumsi hanya dapat dicatat untuk bahan.',
                ]);
            }

            $baseQuantity = $this->toBaseQuantity($locked, $quantity, $unitCode);

            return $this->applyMovement(
                $actor,
                $locked,
                StockMovementType::Consumption,
                bcmul($baseQuantity, '-1', 4),
                null,
                $notes,
                null,
                $reference,
            );
        });
    }

    public function recordPurchaseLine(
        User $actor,
        StockItem $stockItem,
        mixed $baseQuantity,
        mixed $unitCostPerBase,
        Purchase $purchase,
    ): StockMovement {
        return DB::transaction(function () use ($actor, $stockItem, $baseQuantity, $unitCostPerBase, $purchase): StockMovement {
            $quantity = $this->normalizeDecimal($baseQuantity, 4);

            if (bccomp($quantity, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah pembelian harus lebih dari nol.',
                ]);
            }

            return $this->applyMovement(
                $actor,
                $stockItem,
                StockMovementType::Purchase,
                $quantity,
                null,
                "Pembelian {$purchase->invoice_number}.",
                $unitCostPerBase,
                $purchase,
            );
        });
    }

    public function recordPurchaseReversal(
        User $actor,
        StockItem $stockItem,
        mixed $baseQuantity,
        mixed $unitCostPerBase,
        Purchase $purchase,
    ): StockMovement {
        return DB::transaction(function () use ($actor, $stockItem, $baseQuantity, $unitCostPerBase, $purchase): StockMovement {
            $quantity = $this->normalizeDecimal($baseQuantity, 4);

            if (bccomp($quantity, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah pembalik harus lebih dari nol.',
                ]);
            }

            return $this->applyMovement(
                $actor,
                $stockItem,
                StockMovementType::Reversal,
                bcmul($quantity, '-1', 4),
                null,
                "Pembatalan pembelian {$purchase->invoice_number}.",
                $unitCostPerBase,
                $purchase,
            );
        });
    }

    public function recordProductionInput(
        User $actor,
        StockItem $stockItem,
        mixed $baseQuantity,
        mixed $unitCostPerBase,
        ProductionBatch $batch,
    ): StockMovement {
        return DB::transaction(function () use ($actor, $stockItem, $baseQuantity, $unitCostPerBase, $batch): StockMovement {
            $quantity = $this->normalizeDecimal($baseQuantity, 4);

            if (bccomp($quantity, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah bahan produksi harus lebih dari nol.',
                ]);
            }

            return $this->applyMovement(
                $actor,
                $stockItem,
                StockMovementType::ProductionInput,
                bcmul($quantity, '-1', 4),
                null,
                "Bahan untuk produksi #{$batch->getKey()}.",
                $unitCostPerBase,
                $batch,
            );
        });
    }

    public function recordProductionOutput(
        User $actor,
        StockItem $stockItem,
        mixed $baseQuantity,
        mixed $unitCostPerBase,
        ProductionBatch $batch,
    ): StockMovement {
        return DB::transaction(function () use ($actor, $stockItem, $baseQuantity, $unitCostPerBase, $batch): StockMovement {
            $quantity = $this->normalizeDecimal($baseQuantity, 4);

            if (bccomp($quantity, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah hasil produksi harus lebih dari nol.',
                ]);
            }

            return $this->applyMovement(
                $actor,
                $stockItem,
                StockMovementType::ProductionOutput,
                $quantity,
                null,
                "Hasil produksi #{$batch->getKey()}.",
                $unitCostPerBase,
                $batch,
            );
        });
    }

    public function recordSale(
        User $actor,
        StockItem $stockItem,
        mixed $baseQuantity,
        mixed $unitCostPerBase,
        Sale $sale,
    ): StockMovement {
        return DB::transaction(function () use ($actor, $stockItem, $baseQuantity, $unitCostPerBase, $sale): StockMovement {
            $quantity = $this->normalizeDecimal($baseQuantity, 4);

            if (bccomp($quantity, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah penjualan harus lebih dari nol.',
                ]);
            }

            return $this->applyMovement(
                $actor,
                $stockItem,
                StockMovementType::Sale,
                bcmul($quantity, '-1', 4),
                null,
                "Penjualan {$sale->invoice_number}.",
                $unitCostPerBase,
                $sale,
            );
        });
    }

    public function recordSaleReversal(
        User $actor,
        StockItem $stockItem,
        mixed $baseQuantity,
        mixed $unitCostPerBase,
        Sale $sale,
        string $reason,
    ): StockMovement {
        return DB::transaction(function () use ($actor, $stockItem, $baseQuantity, $unitCostPerBase, $sale, $reason): StockMovement {
            $quantity = $this->normalizeDecimal($baseQuantity, 4);

            if (bccomp($quantity, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah pembalik penjualan harus lebih dari nol.',
                ]);
            }

            return $this->applyMovement(
                $actor,
                $stockItem,
                StockMovementType::Reversal,
                $quantity,
                null,
                "Pembatalan penjualan {$sale->invoice_number}: {$reason}",
                $unitCostPerBase,
                $sale,
            );
        });
    }

    public function recordProductionReversal(
        User $actor,
        StockItem $stockItem,
        mixed $signedDelta,
        mixed $unitCostPerBase,
        ProductionBatch $batch,
        string $reason,
    ): StockMovement {
        return DB::transaction(function () use ($actor, $stockItem, $signedDelta, $unitCostPerBase, $batch, $reason): StockMovement {
            $delta = $this->normalizeDecimal($signedDelta, 4);

            if (bccomp($delta, '0', 4) === 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah pembalik produksi tidak boleh nol.',
                ]);
            }

            return $this->applyMovement(
                $actor,
                $stockItem,
                StockMovementType::Reversal,
                $delta,
                null,
                "Pembalik produksi #{$batch->getKey()}: {$reason}",
                $unitCostPerBase,
                $batch,
            );
        });
    }

    /**
     * @return Collection<int, array{stock_item: StockItem, ledger_balance: string, current_stock: string, difference: string, is_consistent: bool}>
     */
    public function reconcile(): Collection
    {
        return StockItem::query()
            ->with(['movements' => fn ($query) => $query->select('id', 'stock_item_id', 'quantity_delta')])
            ->orderBy('name')
            ->get()
            ->map(function (StockItem $stockItem): array {
                $ledgerBalance = '0.0000';

                foreach ($stockItem->movements as $movement) {
                    $ledgerBalance = bcadd($ledgerBalance, (string) $movement->quantity_delta, 4);
                }

                $currentStock = $this->normalizeDecimal($stockItem->current_stock, 4);
                $difference = bcsub($currentStock, $ledgerBalance, 4);

                return [
                    'stock_item' => $stockItem,
                    'ledger_balance' => $ledgerBalance,
                    'current_stock' => $currentStock,
                    'difference' => $difference,
                    'is_consistent' => bccomp($difference, '0', 4) === 0,
                ];
            });
    }

    private function applyMovement(
        User $actor,
        StockItem $stockItem,
        StockMovementType $type,
        string $quantityDelta,
        ?StockAdjustmentReason $reason = null,
        ?string $notes = null,
        mixed $unitCost = null,
        ?Model $reference = null,
    ): StockMovement {
        $locked = StockItem::query()
            ->whereKey($stockItem->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if (! $locked->is_active && $type !== StockMovementType::Reversal) {
            throw ValidationException::withMessages([
                'stock_item_id' => 'Bahan atau produk tidak aktif.',
            ]);
        }

        $delta = $this->normalizeDecimal($quantityDelta, 4);

        if (bccomp($delta, '0', 4) === 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah pergerakan stok tidak boleh nol.',
            ]);
        }

        if ($type === StockMovementType::OpeningBalance && $locked->movements()->exists()) {
            throw ValidationException::withMessages([
                'quantity' => 'Saldo awal hanya dapat dicatat satu kali.',
            ]);
        }

        $balanceBefore = $this->normalizeDecimal($locked->current_stock, 4);
        $balanceAfter = bcadd($balanceBefore, $delta, 4);

        if (bccomp($balanceAfter, '0', 4) < 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Stok tidak mencukupi untuk pergerakan ini.',
            ]);
        }

        $movement = StockMovement::create([
            'stock_item_id' => $locked->getKey(),
            'user_id' => $actor->getKey(),
            'movement_type' => $type,
            'quantity_delta' => $delta,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'unit_cost_snapshot' => $unitCost === null || $unitCost === ''
                ? null
                : $this->normalizeDecimal($unitCost, 6),
            'reason_code' => $reason,
            'notes' => $notes === null || trim($notes) === '' ? null : trim($notes),
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'created_at' => now(),
        ]);

        $locked->update(['current_stock' => $balanceAfter]);

        $this->activityLog->record(
            'inventory.'.$type->value,
            $this->movementDescription($locked, $type, $delta),
            $actor,
            $locked,
            [
                'movement_id' => $movement->getKey(),
                'quantity_delta' => $delta,
                'balance_after' => $balanceAfter,
            ],
        );

        return $movement;
    }

    private function movementDescription(StockItem $stockItem, StockMovementType $type, string $delta): string
    {
        return match ($type) {
            StockMovementType::OpeningBalance => "Saldo awal {$stockItem->name} dicatat.",
            StockMovementType::Adjustment => "Stok {$stockItem->name} disesuaikan ({$delta}).",
            StockMovementType::Consumption => "Stok {$stockItem->name} dikonsumsi ({$delta}).",
            StockMovementType::Purchase => "Pembelian {$stockItem->name} diterima ({$delta}).",
            StockMovementType::ProductionInput => "Bahan {$stockItem->name} dipakai untuk produksi ({$delta}).",
            StockMovementType::ProductionOutput => "Hasil produksi {$stockItem->name} diterima ({$delta}).",
            StockMovementType::Sale => "Penjualan {$stockItem->name} ({$delta}).",
            StockMovementType::Reversal => "Stok {$stockItem->name} dibalik ({$delta}).",
            default => "Stok {$stockItem->name} diperbarui.",
        };
    }

    private function lockStockItem(StockItem $stockItem): StockItem
    {
        return StockItem::query()
            ->whereKey($stockItem->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockIngredient(StockItem $stockItem): StockItem
    {
        $locked = $this->lockStockItem($stockItem);

        if ($locked->type !== StockItemType::Ingredient) {
            throw ValidationException::withMessages([
                'stock_item_id' => 'Data ini bukan bahan.',
            ]);
        }

        return $locked;
    }

    private function toBaseQuantity(StockItem $stockItem, mixed $quantity, ?string $unitCode): string
    {
        $normalized = $this->normalizeDecimal($quantity, 4);

        if (bccomp($normalized, '0', 4) <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah harus lebih dari nol.',
            ]);
        }

        $unitCode = trim((string) $unitCode);

        if ($unitCode === '' || $unitCode === $stockItem->base_unit) {
            return $normalized;
        }

        $unit = $stockItem->units()
            ->where('unit_code', $unitCode)
            ->where('is_active', true)
            ->first();

        if ($unit === null) {
            throw ValidationException::withMessages([
                'unit_code' => 'Satuan tidak dikenal untuk bahan ini.',
            ]);
        }

        $factor = $this->normalizeDecimal($unit->conversion_factor_to_base, 4);

        if (bccomp($factor, '0', 4) <= 0) {
            throw ValidationException::withMessages([
                'unit_code' => 'Faktor konversi satuan tidak valid.',
            ]);
        }

        return bcmul($normalized, $factor, 4);
    }

    private function normalizeDecimal(mixed $value, int $scale): string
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
                'quantity' => 'Jumlah stok tidak valid.',
            ]);
        }

        return bcadd($raw, '0', $scale);
    }
}
