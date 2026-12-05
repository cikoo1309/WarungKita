<?php

namespace App\Services;

use App\Enums\PaymentConfirmationStatus;
use App\Enums\PurchaseStatus;
use App\Enums\SaleStatus;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockItem;
use App\Models\StockMovement;
use Carbon\Carbon;

class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function sales(Carbon $from, Carbon $to): array
    {
        $fromUtc = $from->copy()->utc();
        $toUtc = $to->copy()->utc();
        $timezone = (string) config('dapurkita.business_timezone');

        $sales = Sale::query()
            ->with([
                'items:id,sale_id,product_name,quantity,subtotal',
                'payments:id,sale_id,method,amount',
                'user:id,name',
            ])
            ->whereBetween('sold_at', [$fromUtc, $toUtc])
            ->orderBy('sold_at')
            ->get();

        $completed = $sales->where('status', SaleStatus::Completed);
        $voided = $sales->where('status', SaleStatus::Void);
        $revenue = '0.00';
        $daily = [];
        $topProducts = [];
        $methods = [];
        $cashiers = [];

        foreach ($completed as $sale) {
            $total = $this->money($sale->total_amount);
            $revenue = bcadd($revenue, $total, 2);
            $day = $sale->sold_at->copy()->timezone($timezone)->format('Y-m-d');

            $daily[$day] ??= ['date' => $day, 'count' => 0, 'total' => '0.00'];
            $daily[$day]['count']++;
            $daily[$day]['total'] = bcadd($daily[$day]['total'], $total, 2);

            $cashierName = $sale->user?->name ?? 'Tanpa nama';
            $cashiers[$cashierName] ??= ['name' => $cashierName, 'count' => 0, 'total' => '0.00'];
            $cashiers[$cashierName]['count']++;
            $cashiers[$cashierName]['total'] = bcadd($cashiers[$cashierName]['total'], $total, 2);

            foreach ($sale->items as $item) {
                $name = $item->product_name;
                $topProducts[$name] ??= ['name' => $name, 'quantity' => '0.0000', 'total' => '0.00'];
                $topProducts[$name]['quantity'] = bcadd($topProducts[$name]['quantity'], $this->decimal($item->quantity, 4), 4);
                $topProducts[$name]['total'] = bcadd($topProducts[$name]['total'], $this->money($item->subtotal), 2);
            }

            foreach ($sale->payments as $payment) {
                $label = $payment->method->label();
                $methods[$label] ??= ['label' => $label, 'count' => 0, 'total' => '0.00'];
                $methods[$label]['count']++;
                $methods[$label]['total'] = bcadd($methods[$label]['total'], $this->money($payment->amount), 2);
            }
        }

        $voidTotal = '0.00';

        foreach ($voided as $sale) {
            $voidTotal = bcadd($voidTotal, $this->money($sale->total_amount), 2);
        }

        ksort($daily);
        usort($topProducts, fn (array $a, array $b): int => bccomp($b['total'], $a['total'], 2));
        usort($methods, fn (array $a, array $b): int => bccomp($b['total'], $a['total'], 2));
        usort($cashiers, fn (array $a, array $b): int => bccomp($b['total'], $a['total'], 2));

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'count' => $completed->count(),
            'revenue' => $revenue,
            'average' => $completed->count() === 0
                ? '0.00'
                : bcdiv($revenue, (string) $completed->count(), 2),
            'void_count' => $voided->count(),
            'void_total' => $voidTotal,
            'daily' => array_values($daily),
            'top_products' => array_slice(array_values($topProducts), 0, 10),
            'methods' => array_values($methods),
            'cashiers' => array_values($cashiers),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function inventory(): array
    {
        $items = StockItem::query()
            ->with('product:id,name,stock_item_id')
            ->orderBy('name')
            ->get();

        $stockValue = '0.00';
        $lowStock = 0;
        $outOfStock = 0;

        foreach ($items as $item) {
            $current = $this->decimal($item->current_stock, 4);

            if (bccomp($current, '0', 4) <= 0) {
                $outOfStock++;
            } elseif (bccomp($current, $this->decimal($item->minimum_stock, 4), 4) <= 0) {
                $lowStock++;
            }

            if ($item->average_unit_cost !== null) {
                $stockValue = bcadd(
                    $stockValue,
                    $this->roundMoney(bcmul($current, $this->decimal($item->average_unit_cost, 6), 8)),
                    2,
                );
            }
        }

        $movements = StockMovement::query()
            ->with(['stockItem:id,name,base_unit', 'user:id,name'])
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return [
            'items' => $items,
            'item_count' => $items->count(),
            'low_stock' => $lowStock,
            'out_of_stock' => $outOfStock,
            'stock_value' => $stockValue,
            'movements' => $movements,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function purchases(Carbon $from, Carbon $to): array
    {
        $fromUtc = $from->copy()->utc();
        $toUtc = $to->copy()->utc();

        $purchases = Purchase::query()
            ->with('supplier:id,name')
            ->whereBetween('purchased_at', [$fromUtc, $toUtc])
            ->orderByDesc('purchased_at')
            ->get();

        $posted = $purchases->where('status', PurchaseStatus::Posted);
        $total = '0.00';
        $bySupplier = [];

        foreach ($posted as $purchase) {
            $amount = $this->money($purchase->total_amount);
            $total = bcadd($total, $amount, 2);
            $supplierName = $purchase->supplier?->name ?? 'Tanpa pemasok';
            $bySupplier[$supplierName] ??= ['name' => $supplierName, 'count' => 0, 'total' => '0.00'];
            $bySupplier[$supplierName]['count']++;
            $bySupplier[$supplierName]['total'] = bcadd($bySupplier[$supplierName]['total'], $amount, 2);
        }

        usort($bySupplier, fn (array $a, array $b): int => bccomp($b['total'], $a['total'], 2));

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'purchases' => $purchases,
            'posted_count' => $posted->count(),
            'posted_total' => $total,
            'draft_count' => $purchases->where('status', PurchaseStatus::Draft)->count(),
            'cancelled_count' => $purchases->where('status', PurchaseStatus::Cancelled)->count(),
            'by_supplier' => array_values($bySupplier),
            'payable' => $this->supplierPayable(),
        ];
    }

    private function supplierPayable(): string
    {
        $purchases = Purchase::query()
            ->where('status', PurchaseStatus::Posted)
            ->withSum([
                'payments as confirmed_paid_amount' => fn ($query) => $query
                    ->where('confirmation_status', PaymentConfirmationStatus::Confirmed),
            ], 'amount')
            ->get(['id', 'total_amount']);

        $payable = '0.00';

        foreach ($purchases as $purchase) {
            $remaining = bcsub(
                $this->money($purchase->total_amount),
                $this->money($purchase->confirmed_paid_amount),
                2,
            );

            if (bccomp($remaining, '0', 2) > 0) {
                $payable = bcadd($payable, $remaining, 2);
            }
        }

        return $payable;
    }

    private function money(mixed $value): string
    {
        return $this->decimal($value, 2);
    }

    private function decimal(mixed $value, int $scale): string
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
            return bcadd('0', '0', $scale);
        }

        return bcadd($raw, '0', $scale);
    }

    private function roundMoney(string $value): string
    {
        $adjustment = bccomp($value, '0', 8) < 0 ? '-0.005' : '0.005';

        return bcadd($value, $adjustment, 2);
    }
}
