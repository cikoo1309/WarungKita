<?php

namespace App\Services;

use App\Enums\CostStatus;
use App\Enums\ExpenseStatus;
use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Enums\PurchaseStatus;
use App\Enums\SaleStatus;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\PurchasePaymentReversal;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;

class FinanceService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(Carbon $from, Carbon $to): array
    {
        $fromUtc = $from->copy()->utc();
        $toUtc = $to->copy()->utc();

        $sales = Sale::query()
            ->where('status', SaleStatus::Completed)
            ->whereBetween('sold_at', [$fromUtc, $toUtc])
            ->get(['id', 'total_amount']);

        $revenue = '0.00';

        foreach ($sales as $sale) {
            $revenue = bcadd($revenue, $this->money($sale->total_amount), 2);
        }

        $saleIds = $sales->pluck('id')->all();
        $knownRevenue = '0.00';
        $unknownRevenue = '0.00';
        $knownCogs = '0.00';
        $knownItems = 0;
        $unknownItems = 0;

        if ($saleIds !== []) {
            $items = SaleItem::query()
                ->whereIn('sale_id', $saleIds)
                ->get(['quantity', 'unit_cost_snapshot', 'cogs_status', 'subtotal']);

            foreach ($items as $item) {
                $lineSubtotal = $this->money($item->subtotal);

                if ($item->cogs_status === CostStatus::Known && $item->unit_cost_snapshot !== null) {
                    $knownItems++;
                    $knownRevenue = bcadd($knownRevenue, $lineSubtotal, 2);
                    $knownCogs = bcadd(
                        $knownCogs,
                        $this->roundMoney(bcmul(
                            $this->decimal($item->quantity, 4),
                            $this->decimal($item->unit_cost_snapshot, 6),
                            8,
                        )),
                        2,
                    );
                } else {
                    $unknownItems++;
                    $unknownRevenue = bcadd($unknownRevenue, $lineSubtotal, 2);
                }
            }
        }

        $expenses = Expense::query()
            ->where('status', ExpenseStatus::Posted)
            ->whereBetween('expense_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get(['amount']);

        $expenseTotal = '0.00';

        foreach ($expenses as $expense) {
            $expenseTotal = bcadd($expenseTotal, $this->money($expense->amount), 2);
        }

        $salesCashIn = $this->sumPayments($fromUtc, $toUtc);
        $supplierCashOut = $this->sumPurchasePayments($fromUtc, $toUtc);
        $supplierReversals = $this->sumPurchasePaymentReversals($fromUtc, $toUtc);
        $expenseCashOut = $this->sumExpensePayments($fromUtc, $toUtc);

        $cashIn = bcadd($salesCashIn, $supplierReversals, 2);
        $cashOut = bcadd($supplierCashOut, $expenseCashOut, 2);
        $grossProfit = bcsub($revenue, $knownCogs, 2);
        $estimatedProfit = bcsub($grossProfit, $expenseTotal, 2);
        $coverage = bccomp($revenue, '0', 2) === 0
            ? 0.0
            : round((float) bcdiv(bcmul($knownRevenue, '100', 4), $revenue, 4), 1);

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'sale_count' => $sales->count(),
            'expense_count' => $expenses->count(),
            'revenue' => $revenue,
            'known_revenue' => $knownRevenue,
            'unknown_revenue' => $unknownRevenue,
            'known_cogs' => $knownCogs,
            'gross_profit' => $grossProfit,
            'expenses' => $expenseTotal,
            'estimated_profit' => $estimatedProfit,
            'known_items' => $knownItems,
            'unknown_items' => $unknownItems,
            'cogs_coverage_percent' => $coverage,
            'cash_in_sales' => $salesCashIn,
            'cash_in_supplier_reversals' => $supplierReversals,
            'cash_in' => $cashIn,
            'cash_out_supplier_payments' => $supplierCashOut,
            'cash_out_expenses' => $expenseCashOut,
            'cash_out' => $cashOut,
            'cash_net' => bcsub($cashIn, $cashOut, 2),
            'supplier_payable' => $this->supplierPayable(),
        ];
    }

    private function sumPayments(Carbon $fromUtc, Carbon $toUtc): string
    {
        $payments = Payment::query()
            ->where('method', PaymentMethod::Cash)
            ->where('confirmation_status', PaymentConfirmationStatus::Confirmed)
            ->whereBetween('paid_at', [$fromUtc, $toUtc])
            ->whereHas('sale', fn ($query) => $query->where('status', SaleStatus::Completed))
            ->get(['amount']);

        $total = '0.00';

        foreach ($payments as $payment) {
            $total = bcadd($total, $this->money($payment->amount), 2);
        }

        return $total;
    }

    private function sumPurchasePayments(Carbon $fromUtc, Carbon $toUtc): string
    {
        $payments = PurchasePayment::query()
            ->where('method', PaymentMethod::Cash)
            ->where('confirmation_status', PaymentConfirmationStatus::Confirmed)
            ->whereBetween('paid_at', [$fromUtc, $toUtc])
            ->get(['amount']);

        $total = '0.00';

        foreach ($payments as $payment) {
            $total = bcadd($total, $this->money($payment->amount), 2);
        }

        return $total;
    }

    private function sumPurchasePaymentReversals(Carbon $fromUtc, Carbon $toUtc): string
    {
        $reversals = PurchasePaymentReversal::query()
            ->whereBetween('reversed_at', [$fromUtc, $toUtc])
            ->whereHas('payment', fn ($query) => $query->where('method', PaymentMethod::Cash))
            ->get(['amount']);

        $total = '0.00';

        foreach ($reversals as $reversal) {
            $total = bcadd($total, $this->money($reversal->amount), 2);
        }

        return $total;
    }

    private function sumExpensePayments(Carbon $fromUtc, Carbon $toUtc): string
    {
        $expenses = Expense::query()
            ->where('status', ExpenseStatus::Posted)
            ->where('payment_method', PaymentMethod::Cash)
            ->whereBetween('paid_at', [$fromUtc, $toUtc])
            ->get(['amount']);

        $total = '0.00';

        foreach ($expenses as $expense) {
            $total = bcadd($total, $this->money($expense->amount), 2);
        }

        return $total;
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
