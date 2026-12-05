<?php

namespace App\Services;

use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Enums\PurchaseStatus;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchasePayment;
use App\Models\PurchasePaymentReversal;
use App\Models\StockItem;
use App\Models\StockItemUnit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        private InventoryService $inventory,
        private CashSessionService $cashSessions,
        private ActivityLogService $activityLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDraft(User $actor, array $data): Purchase
    {
        return DB::transaction(function () use ($actor, $data): Purchase {
            [$items, $subtotal] = $this->buildItems($data['items']);

            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'] ?? null,
                'user_id' => $actor->getKey(),
                'invoice_number' => $this->nextInvoiceNumber(),
                'status' => PurchaseStatus::Draft,
                'purchased_at' => $this->toUtc($data['purchased_at']),
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'notes' => $this->nullableString($data['notes'] ?? null),
            ]);

            $purchase->items()->createMany($items);

            $this->activityLog->record(
                'purchase.created',
                "Draf pembelian {$purchase->invoice_number} dibuat.",
                $actor,
                $purchase,
                ['item_count' => count($items), 'total' => $subtotal],
            );

            return $purchase->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDraft(User $actor, Purchase $purchase, array $data): Purchase
    {
        return DB::transaction(function () use ($actor, $purchase, $data): Purchase {
            $locked = $this->lockPurchase($purchase);

            if ($locked->status !== PurchaseStatus::Draft) {
                throw ValidationException::withMessages([
                    'purchase' => 'Hanya pembelian berstatus draf yang dapat diubah.',
                ]);
            }

            [$items, $subtotal] = $this->buildItems($data['items']);

            $locked->items()->delete();
            $locked->items()->createMany($items);

            $locked->update([
                'supplier_id' => $data['supplier_id'] ?? null,
                'purchased_at' => $this->toUtc($data['purchased_at']),
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'notes' => $this->nullableString($data['notes'] ?? null),
            ]);

            $this->activityLog->record(
                'purchase.updated',
                "Draf pembelian {$locked->invoice_number} diperbarui.",
                $actor,
                $locked,
                ['item_count' => count($items), 'total' => $subtotal],
            );

            return $locked->refresh();
        });
    }

    public function post(User $actor, Purchase $purchase): Purchase
    {
        return DB::transaction(function () use ($actor, $purchase): Purchase {
            $locked = $this->lockPurchase($purchase);

            if ($locked->status !== PurchaseStatus::Draft) {
                throw ValidationException::withMessages([
                    'purchase' => 'Hanya pembelian berstatus draf yang dapat diposting.',
                ]);
            }

            $items = $locked->items()->orderBy('id')->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Pembelian harus memiliki minimal satu item.',
                ]);
            }

            foreach ($items as $index => $item) {
                $stockItem = StockItem::query()
                    ->whereKey($item->stock_item_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $stockItem->is_active) {
                    throw ValidationException::withMessages([
                        "items.{$index}.stock_item_id" => 'Bahan atau produk tidak aktif.',
                    ]);
                }

                $newAverageCost = $this->nextAverageCost($stockItem, $item);

                $this->inventory->recordPurchaseLine(
                    $actor,
                    $stockItem,
                    $item->base_quantity,
                    $item->unit_cost_per_base,
                    $locked,
                );

                $stockItem->update(['average_unit_cost' => $newAverageCost]);
            }

            $locked->update([
                'status' => PurchaseStatus::Posted,
                'posted_at' => now(),
            ]);

            $this->activityLog->record(
                'purchase.posted',
                "Pembelian {$locked->invoice_number} diposting.",
                $actor,
                $locked,
                ['item_count' => $items->count(), 'total' => (string) $locked->total_amount],
            );

            return $locked->refresh();
        });
    }

    public function cancel(User $actor, Purchase $purchase, string $reason): Purchase
    {
        return DB::transaction(function () use ($actor, $purchase, $reason): Purchase {
            $locked = $this->lockPurchase($purchase);

            if ($locked->status === PurchaseStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'purchase' => 'Pembelian ini sudah dibatalkan.',
                ]);
            }

            if ($locked->status === PurchaseStatus::Posted) {
                if ($locked->payments()->exists()) {
                    throw ValidationException::withMessages([
                        'purchase' => 'Pembelian yang sudah memiliki pembayaran tidak dapat dibatalkan otomatis.',
                    ]);
                }

                $items = $locked->items()->orderBy('id')->get();

                foreach ($items->groupBy('stock_item_id') as $stockItemId => $stockItemItems) {
                    $stockItem = StockItem::query()
                        ->whereKey($stockItemId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $totalBase = '0.0000';
                    $totalCostValue = '0.000000';

                    foreach ($stockItemItems as $item) {
                        $baseQuantity = $this->normalizeDecimal($item->base_quantity, 4);
                        $costPerBase = $this->normalizeDecimal($item->unit_cost_per_base, 6);

                        $totalBase = bcadd($totalBase, $baseQuantity, 4);
                        $totalCostValue = bcadd(
                            $totalCostValue,
                            bcmul($baseQuantity, $costPerBase, 6),
                            6,
                        );
                    }

                    $currentStock = $this->normalizeDecimal($stockItem->current_stock, 4);

                    if (bccomp($currentStock, $totalBase, 4) < 0) {
                        throw ValidationException::withMessages([
                            'purchase' => "Stok {$stockItem->name} tidak mencukupi untuk membatalkan pembelian ini.",
                        ]);
                    }

                    $afterStock = bcsub($currentStock, $totalBase, 4);
                    $newAverageCost = null;

                    if ($stockItem->average_unit_cost !== null) {
                        $currentCost = $this->normalizeDecimal($stockItem->average_unit_cost, 6);
                        $remainingValue = bcsub(
                            bcmul($currentStock, $currentCost, 6),
                            $totalCostValue,
                            6,
                        );

                        if (bccomp($afterStock, '0', 4) > 0 && bccomp($remainingValue, '0', 6) >= 0) {
                            $newAverageCost = bcdiv($remainingValue, $afterStock, 6);
                        }
                    }

                    $costPerBase = bccomp($totalBase, '0', 4) > 0
                        ? bcdiv($totalCostValue, $totalBase, 6)
                        : null;

                    $this->inventory->recordPurchaseReversal(
                        $actor,
                        $stockItem,
                        $totalBase,
                        $costPerBase,
                        $locked,
                    );

                    $stockItem->update(['average_unit_cost' => $newAverageCost]);
                }
            }

            $locked->update([
                'status' => PurchaseStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => trim($reason),
            ]);

            $this->activityLog->record(
                'purchase.cancelled',
                "Pembelian {$locked->invoice_number} dibatalkan.",
                $actor,
                $locked,
                ['reason' => trim($reason)],
            );

            return $locked->refresh();
        });
    }

    public function addPayment(
        User $actor,
        Purchase $purchase,
        mixed $amount,
        PaymentMethod $method,
        mixed $paidAt = null,
        ?string $referenceNumber = null,
        ?string $notes = null,
    ): PurchasePayment {
        return DB::transaction(function () use ($actor, $purchase, $amount, $method, $paidAt, $referenceNumber, $notes): PurchasePayment {
            $locked = $this->lockPurchase($purchase);

            if ($locked->status !== PurchaseStatus::Posted) {
                throw ValidationException::withMessages([
                    'amount' => 'Pembayaran hanya dapat dicatat untuk pembelian yang sudah diposting.',
                ]);
            }

            $normalizedAmount = $this->normalizeDecimal($amount, 2, 'amount');

            if (bccomp($normalizedAmount, '0', 2) <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Jumlah pembayaran harus lebih dari nol.',
                ]);
            }

            $paid = $this->confirmedPaidAmount($locked);
            $remaining = bcsub($this->normalizeDecimal($locked->total_amount, 2), $paid, 2);

            if (bccomp($normalizedAmount, $remaining, 2) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Jumlah pembayaran melebihi sisa kewajiban pembelian.',
                ]);
            }

            $cashSession = $method->isCash()
                ? $this->cashSessions->requireActiveForCash($actor)
                : null;

            $payment = PurchasePayment::create([
                'purchase_id' => $locked->getKey(),
                'user_id' => $actor->getKey(),
                'cash_session_id' => $cashSession?->getKey(),
                'method' => $method,
                'amount' => $normalizedAmount,
                'paid_at' => $this->toUtc($paidAt ?? now()),
                'reference_number' => $this->nullableString($referenceNumber),
                'confirmation_status' => PaymentConfirmationStatus::Confirmed,
                'confirmed_by' => $actor->getKey(),
                'confirmed_at' => now(),
                'notes' => $this->nullableString($notes),
            ]);

            $this->activityLog->record(
                'purchase.payment_recorded',
                "Pembayaran {$locked->invoice_number} dicatat.",
                $actor,
                $locked,
                [
                    'payment_id' => $payment->getKey(),
                    'amount' => $normalizedAmount,
                    'method' => $method->value,
                ],
            );

            return $payment->refresh();
        });
    }

    public function reversePayment(
        User $actor,
        Purchase $purchase,
        PurchasePayment $payment,
        string $reason,
    ): PurchasePaymentReversal {
        return DB::transaction(function () use ($actor, $purchase, $payment, $reason): PurchasePaymentReversal {
            $lockedPayment = PurchasePayment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->purchase_id !== $purchase->getKey()) {
                abort(404);
            }

            if ($lockedPayment->confirmation_status !== PaymentConfirmationStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini tidak dapat dibalik.',
                ]);
            }

            if (trim($reason) === '') {
                throw ValidationException::withMessages([
                    'reason' => 'Alasan pembalik wajib diisi.',
                ]);
            }

            $cashSession = $lockedPayment->method->isCash()
                ? $this->cashSessions->requireActiveForCash($actor)
                : null;

            $reversal = PurchasePaymentReversal::create([
                'purchase_payment_id' => $lockedPayment->getKey(),
                'reversed_by' => $actor->getKey(),
                'cash_session_id' => $cashSession?->getKey(),
                'amount' => $lockedPayment->amount,
                'reason' => trim($reason),
                'reversed_at' => now(),
            ]);

            $lockedPayment->update([
                'confirmation_status' => PaymentConfirmationStatus::Reversed,
            ]);

            $this->activityLog->record(
                'purchase.payment_reversed',
                "Pembayaran {$purchase->invoice_number} dibalik.",
                $actor,
                $purchase,
                [
                    'payment_id' => $lockedPayment->getKey(),
                    'reversal_id' => $reversal->getKey(),
                    'amount' => (string) $lockedPayment->amount,
                ],
            );

            return $reversal->refresh();
        });
    }

    private function nextAverageCost(StockItem $stockItem, PurchaseItem $item): ?string
    {
        $currentStock = $this->normalizeDecimal($stockItem->current_stock, 4);
        $baseQuantity = $this->normalizeDecimal($item->base_quantity, 4);
        $costPerBase = $this->normalizeDecimal($item->unit_cost_per_base, 6);

        if (bccomp($currentStock, '0', 4) === 0) {
            return $costPerBase;
        }

        if ($stockItem->average_unit_cost === null) {
            return null;
        }

        $currentCost = $this->normalizeDecimal($stockItem->average_unit_cost, 6);
        $newStock = bcadd($currentStock, $baseQuantity, 4);

        if (bccomp($newStock, '0', 4) === 0) {
            return null;
        }

        $currentValue = bcmul($currentStock, $currentCost, 6);
        $incomingValue = bcmul($baseQuantity, $costPerBase, 6);
        $totalValue = bcadd($currentValue, $incomingValue, 6);

        return bcdiv($totalValue, $newStock, 6);
    }

    private function confirmedPaidAmount(Purchase $purchase): string
    {
        $paid = '0.00';

        foreach ($purchase->payments()->where('confirmation_status', PaymentConfirmationStatus::Confirmed)->get() as $payment) {
            $paid = bcadd($paid, $this->normalizeDecimal($payment->amount, 2), 2);
        }

        return $paid;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{0: array<int, array<string, mixed>>, 1: string}
     */
    private function buildItems(array $items): array
    {
        $builtItems = [];
        $subtotal = '0.00';

        foreach ($items as $index => $item) {
            $stockItem = StockItem::query()
                ->whereKey($item['stock_item_id'] ?? null)
                ->first();

            if ($stockItem === null || ! $stockItem->is_active) {
                throw ValidationException::withMessages([
                    "items.{$index}.stock_item_id" => 'Bahan atau produk tidak aktif.',
                ]);
            }

            $unitCode = trim((string) ($item['unit_code'] ?? $stockItem->base_unit));
            $unit = $this->resolveUnit($stockItem, $unitCode);

            if ($unit === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_code" => 'Satuan tidak dikenal untuk item ini.',
                ]);
            }

            $quantity = $this->normalizeDecimal($item['quantity'] ?? null, 4, "items.{$index}.quantity");
            $unitCost = $this->normalizeDecimal($item['unit_cost'] ?? null, 2, "items.{$index}.unit_cost");

            if (bccomp($quantity, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'Jumlah harus lebih dari nol.',
                ]);
            }

            if (bccomp($unitCost, '0', 2) <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_cost" => 'Harga satuan harus lebih dari nol.',
                ]);
            }

            $factor = $this->normalizeDecimal($unit->conversion_factor_to_base, 4);

            if (bccomp($factor, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_code" => 'Faktor konversi satuan tidak valid.',
                ]);
            }

            $baseQuantity = bcmul($quantity, $factor, 4);
            $costPerBase = bcdiv($unitCost, $factor, 6);
            $lineSubtotal = $this->roundMoney(bcmul($quantity, $unitCost, 8));

            $builtItems[] = [
                'stock_item_id' => $stockItem->getKey(),
                'input_quantity' => $quantity,
                'input_unit_code' => $unitCode,
                'conversion_factor_to_base' => $factor,
                'base_quantity' => $baseQuantity,
                'unit_cost_input' => $unitCost,
                'unit_cost_per_base' => $costPerBase,
                'subtotal' => $lineSubtotal,
            ];

            $subtotal = bcadd($subtotal, $lineSubtotal, 2);
        }

        return [$builtItems, $subtotal];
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

    private function lockPurchase(Purchase $purchase): Purchase
    {
        return Purchase::query()
            ->whereKey($purchase->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function nextInvoiceNumber(): string
    {
        $timezone = (string) config('dapurkita.business_timezone');
        $date = now($timezone)->format('Ymd');
        $prefix = "PO-{$date}-";
        $sequence = 1;

        do {
            $invoiceNumber = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Purchase::query()->where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
    }

    private function toUtc(mixed $value): Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->utc();
        }

        $timezone = (string) config('dapurkita.business_timezone');

        return Carbon::parse((string) $value, $timezone)->utc();
    }

    private function normalizeDecimal(mixed $value, int $scale, string $field = 'amount'): string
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
