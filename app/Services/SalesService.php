<?php

namespace App\Services;

use App\Enums\CostStatus;
use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductTrackingMode;
use App\Enums\SaleStatus;
use App\Models\CashSession;
use App\Models\IdempotencyRecord;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SalesService
{
    private const IDEMPOTENCY_ACTION = 'sale.checkout';

    public function __construct(
        private InventoryService $inventory,
        private CashSessionService $cashSessions,
        private ActivityLogService $activityLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function checkout(User $actor, array $data): Sale
    {
        $idempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));

        if ($idempotencyKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Kunci idempotensi checkout wajib dikirim.',
            ]);
        }

        $requestHash = $this->requestHash($data);
        $existing = $this->findIdempotencyRecord($actor, $idempotencyKey);

        if ($existing !== null) {
            return $this->replay($existing, $requestHash);
        }

        try {
            return DB::transaction(function () use ($actor, $data, $idempotencyKey, $requestHash): Sale {
                $existing = IdempotencyRecord::query()
                    ->where('user_id', $actor->getKey())
                    ->where('action', self::IDEMPOTENCY_ACTION)
                    ->where('key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return $this->replay($existing, $requestHash);
                }

                $record = IdempotencyRecord::create([
                    'user_id' => $actor->getKey(),
                    'action' => self::IDEMPOTENCY_ACTION,
                    'key' => $idempotencyKey,
                    'request_hash' => $requestHash,
                ]);

                [$items, $subtotal, $products] = $this->buildItems($data['items'] ?? null);
                $payments = $this->buildPayments($data['payments'] ?? null, $subtotal);
                $cashSession = $this->cashSessionFor($actor, $payments);

                $soldAt = now()->utc();
                $sale = Sale::create([
                    'user_id' => $actor->getKey(),
                    'invoice_number' => $this->nextInvoiceNumber(),
                    'subtotal' => $subtotal,
                    'discount_amount' => '0.00',
                    'total_amount' => $subtotal,
                    'status' => SaleStatus::Completed,
                    'sold_at' => $soldAt,
                    'idempotency_key' => $idempotencyKey,
                    'notes' => $this->nullableString($data['notes'] ?? null),
                ]);

                $sale->items()->createMany($items);

                foreach ($payments as $payment) {
                    $sale->payments()->create([
                        ...$payment,
                        'user_id' => $actor->getKey(),
                        'cash_session_id' => $payment['method']->isCash() ? $cashSession?->getKey() : null,
                        'confirmed_by' => $actor->getKey(),
                        'confirmed_at' => $soldAt,
                        'paid_at' => $soldAt,
                    ]);
                }

                foreach ($items as $item) {
                    if ($item['stock_tracking_mode'] !== ProductTrackingMode::FinishedStock) {
                        continue;
                    }

                    $product = $products[$item['product_id']];
                    $stockItem = StockItem::query()
                        ->whereKey($product->stock_item_id)
                        ->firstOrFail();

                    $this->inventory->recordSale(
                        $actor,
                        $stockItem,
                        $item['quantity'],
                        $item['unit_cost_snapshot'],
                        $sale,
                    );
                }

                $record->update([
                    'response_type' => 'sale',
                    'response_id' => $sale->getKey(),
                    'response_payload' => [
                        'invoice_number' => $sale->invoice_number,
                        'total_amount' => $subtotal,
                    ],
                ]);

                $this->activityLog->record(
                    'sale.completed',
                    "Penjualan {$sale->invoice_number} selesai.",
                    $actor,
                    $sale,
                    [
                        'item_count' => count($items),
                        'total_amount' => $subtotal,
                        'payment_count' => count($payments),
                    ],
                );

                return $sale->load(['items', 'payments']);
            });
        } catch (QueryException $exception) {
            $existing = $this->findIdempotencyRecord($actor, $idempotencyKey);

            if ($existing !== null) {
                return $this->replay($existing, $requestHash);
            }

            throw $exception;
        }
    }

    public function void(User $actor, Sale $sale, string $reason): Sale
    {
        return DB::transaction(function () use ($actor, $sale, $reason): Sale {
            $locked = Sale::query()
                ->whereKey($sale->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== SaleStatus::Completed) {
                throw ValidationException::withMessages([
                    'sale' => 'Transaksi ini tidak dapat dibatalkan.',
                ]);
            }

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'Alasan pembatalan wajib diisi.',
                ]);
            }

            foreach ($locked->items()->orderBy('id')->get() as $item) {
                if ($item->stock_tracking_mode !== ProductTrackingMode::FinishedStock || $item->product_id === null) {
                    continue;
                }

                $product = Product::query()
                    ->whereKey($item->product_id)
                    ->first();

                if ($product === null || $product->stock_item_id === null) {
                    throw ValidationException::withMessages([
                        'sale' => 'Produk pada transaksi ini tidak lagi memiliki stok barang jadi.',
                    ]);
                }

                $stockItem = StockItem::query()
                    ->whereKey($product->stock_item_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->inventory->recordSaleReversal(
                    $actor,
                    $stockItem,
                    $item->quantity,
                    $item->unit_cost_snapshot,
                    $locked,
                    $reason,
                );
            }

            $locked->update([
                'status' => SaleStatus::Void,
                'voided_at' => now(),
                'voided_by' => $actor->getKey(),
                'void_reason' => $reason,
            ]);

            $this->activityLog->record(
                'sale.voided',
                "Penjualan {$locked->invoice_number} dibatalkan.",
                $actor,
                $locked,
                ['reason' => $reason],
            );

            return $locked->refresh()->load(['items', 'payments', 'voidedBy:id,name']);
        });
    }

    private function findIdempotencyRecord(User $actor, string $key): ?IdempotencyRecord
    {
        return IdempotencyRecord::query()
            ->where('user_id', $actor->getKey())
            ->where('action', self::IDEMPOTENCY_ACTION)
            ->where('key', $key)
            ->first();
    }

    private function replay(IdempotencyRecord $record, string $requestHash): Sale
    {
        if (! hash_equals($record->request_hash, $requestHash)) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Kunci idempotensi sudah dipakai untuk data checkout yang berbeda.',
            ]);
        }

        $sale = Sale::query()->find($record->response_id);

        if ($sale === null) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Transaksi untuk kunci idempotensi ini tidak ditemukan.',
            ]);
        }

        return $sale->load(['items', 'payments']);
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: string, 2: array<int, Product>}
     */
    private function buildItems(mixed $items): array
    {
        if (! is_array($items) || $items === []) {
            throw ValidationException::withMessages([
                'items' => 'Keranjang harus memiliki minimal satu produk.',
            ]);
        }

        $quantities = [];
        $firstIndex = [];

        foreach (array_values($items) as $index => $item) {
            if (! is_array($item)) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'Produk tidak valid.',
                ]);
            }

            $productId = (int) ($item['product_id'] ?? 0);
            $quantity = $this->normalizeDecimal($item['quantity'] ?? null, 4, "items.{$index}.quantity");

            if ($productId <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'Produk tidak valid.',
                ]);
            }

            if (bccomp($quantity, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'Jumlah produk harus lebih dari nol.',
                ]);
            }

            $quantities[$productId] = isset($quantities[$productId])
                ? bcadd($quantities[$productId], $quantity, 4)
                : $quantity;
            $firstIndex[$productId] ??= $index;
        }

        $productIds = array_keys($quantities);
        sort($productIds);

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $rows = [];
        $subtotal = '0.00';

        foreach ($productIds as $productId) {
            $index = $firstIndex[$productId];
            $product = $products->get($productId);

            if ($product === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'Produk tidak ditemukan.',
                ]);
            }

            if (! $product->is_active || ! $product->is_available) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => "Produk {$product->name} sedang tidak tersedia.",
                ]);
            }

            $quantity = $quantities[$productId];
            $unitPrice = $this->normalizeDecimal($product->selling_price, 2, "items.{$index}.unit_price");
            $lineSubtotal = $this->roundMoney(bcmul($quantity, $unitPrice, 8));

            $unitCost = null;

            if ($product->stock_tracking_mode === ProductTrackingMode::FinishedStock && $product->stockItem !== null) {
                $unitCost = $product->stockItem->average_unit_cost === null
                    ? null
                    : $this->normalizeDecimal($product->stockItem->average_unit_cost, 6);
            }

            $rows[] = [
                'product_id' => $product->getKey(),
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'stock_tracking_mode' => $product->stock_tracking_mode,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_amount' => '0.00',
                'subtotal' => $lineSubtotal,
                'unit_cost_snapshot' => $unitCost,
                'cogs_status' => $unitCost === null ? CostStatus::Unknown : CostStatus::Known,
            ];

            $subtotal = bcadd($subtotal, $lineSubtotal, 2);
        }

        $this->assertStockAvailable($rows, $products);

        return [$rows, $subtotal, $products->all()];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  Collection<int, Product>  $products
     */
    private function assertStockAvailable(array $rows, $products): void
    {
        $required = [];

        foreach ($rows as $row) {
            if ($row['stock_tracking_mode'] !== ProductTrackingMode::FinishedStock) {
                continue;
            }

            $product = $products->get($row['product_id']);
            $stockItemId = $product?->stock_item_id;

            if ($stockItemId === null) {
                throw ValidationException::withMessages([
                    'items' => "Produk {$row['product_name']} belum memiliki stok barang jadi.",
                ]);
            }

            $required[$stockItemId] = isset($required[$stockItemId])
                ? bcadd($required[$stockItemId], $row['quantity'], 4)
                : $row['quantity'];
        }

        ksort($required);

        foreach ($required as $stockItemId => $quantity) {
            $stockItem = StockItem::query()
                ->whereKey($stockItemId)
                ->lockForUpdate()
                ->first();

            if ($stockItem === null || ! $stockItem->is_active) {
                throw ValidationException::withMessages([
                    'items' => 'Stok barang jadi untuk salah satu produk tidak aktif.',
                ]);
            }

            if (bccomp((string) $stockItem->current_stock, $quantity, 4) < 0) {
                throw ValidationException::withMessages([
                    'items' => "Stok {$stockItem->name} tidak mencukupi untuk penjualan ini.",
                ]);
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildPayments(mixed $payments, string $total): array
    {
        if (! is_array($payments) || $payments === []) {
            throw ValidationException::withMessages([
                'payments' => 'Pembayaran harus memiliki minimal satu baris.',
            ]);
        }

        $rows = [];
        $allocated = '0.00';

        foreach (array_values($payments) as $index => $payment) {
            if (! is_array($payment)) {
                throw ValidationException::withMessages([
                    "payments.{$index}.method" => 'Pembayaran tidak valid.',
                ]);
            }

            $method = PaymentMethod::tryFrom(trim((string) ($payment['method'] ?? '')));

            if ($method === null) {
                throw ValidationException::withMessages([
                    "payments.{$index}.method" => 'Metode pembayaran tidak dikenal.',
                ]);
            }

            $amount = $this->normalizeDecimal($payment['amount'] ?? null, 2, "payments.{$index}.amount");

            if (bccomp($amount, '0', 2) <= 0) {
                throw ValidationException::withMessages([
                    "payments.{$index}.amount" => 'Nominal pembayaran harus lebih dari nol.',
                ]);
            }

            $confirmed = filter_var($payment['confirmed'] ?? false, FILTER_VALIDATE_BOOL);

            if (! $method->isCash() && ! $confirmed) {
                throw ValidationException::withMessages([
                    "payments.{$index}.confirmed" => 'Konfirmasi pembayaran non-tunai wajib dicentang.',
                ]);
            }

            $amountReceived = null;
            $changeAmount = null;

            if ($method->isCash()) {
                $rawReceived = $payment['amount_received'] ?? null;
                $amountReceived = $rawReceived === null || trim((string) $rawReceived) === ''
                    ? $amount
                    : $this->normalizeDecimal($rawReceived, 2, "payments.{$index}.amount_received");

                if (bccomp($amountReceived, $amount, 2) < 0) {
                    throw ValidationException::withMessages([
                        "payments.{$index}.amount_received" => 'Uang tunai yang diterima kurang dari nominal pembayaran.',
                    ]);
                }

                $changeAmount = bcsub($amountReceived, $amount, 2);
            }

            $rows[] = [
                'method' => $method,
                'amount' => $amount,
                'amount_received' => $amountReceived,
                'change_amount' => $changeAmount,
                'reference_number' => $this->nullableString($payment['reference_number'] ?? null),
                'confirmation_status' => PaymentConfirmationStatus::Confirmed,
            ];

            $allocated = bcadd($allocated, $amount, 2);
        }

        if (bccomp($allocated, $total, 2) !== 0) {
            throw ValidationException::withMessages([
                'payments' => 'Total pembayaran harus sama persis dengan total transaksi.',
            ]);
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function requestHash(array $data): string
    {
        $items = [];

        foreach (is_array($data['items'] ?? null) ? $data['items'] : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $productId = (int) ($item['product_id'] ?? 0);
            $quantity = $this->normalizeDecimal($item['quantity'] ?? null, 4);
            $items[$productId] = isset($items[$productId])
                ? bcadd($items[$productId], $quantity, 4)
                : $quantity;
        }

        ksort($items);

        $payments = [];

        foreach (is_array($data['payments'] ?? null) ? $data['payments'] : [] as $payment) {
            if (! is_array($payment)) {
                continue;
            }

            $payments[] = [
                'method' => trim((string) ($payment['method'] ?? '')),
                'amount' => $this->normalizeDecimal($payment['amount'] ?? null, 2),
                'amount_received' => $this->normalizeDecimal($payment['amount_received'] ?? null, 2),
                'reference_number' => trim((string) ($payment['reference_number'] ?? '')),
                'confirmed' => filter_var($payment['confirmed'] ?? false, FILTER_VALIDATE_BOOL),
            ];
        }

        usort($payments, fn (array $a, array $b): int => strcmp(json_encode($a), json_encode($b)));

        return hash('sha256', json_encode([
            'items' => $items,
            'payments' => $payments,
            'notes' => trim((string) ($data['notes'] ?? '')),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param  array<int, array<string, mixed>>  $payments
     */
    private function cashSessionFor(User $actor, array $payments): ?CashSession
    {
        foreach ($payments as $payment) {
            if ($payment['method']->isCash()) {
                return $this->cashSessions->requireActiveForCash($actor);
            }
        }

        return null;
    }

    private function nextInvoiceNumber(): string
    {
        $timezone = (string) config('dapurkita.business_timezone');
        $prefix = 'INV-'.now($timezone)->format('Ymd').'-';

        do {
            $invoiceNumber = $prefix.strtoupper(Str::random(6));
        } while (Sale::query()->where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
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
