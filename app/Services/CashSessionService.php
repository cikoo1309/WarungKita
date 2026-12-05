<?php

namespace App\Services;

use App\Enums\CashSessionStatus;
use App\Enums\ExpenseStatus;
use App\Enums\PaymentConfirmationStatus;
use App\Enums\SaleStatus;
use App\Models\CashSession;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\PurchasePayment;
use App\Models\PurchasePaymentReversal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashSessionService
{
    public function __construct(private ActivityLogService $activityLog) {}

    public function isEnabled(): bool
    {
        return (bool) config('dapurkita.features.cash_sessions');
    }

    public function active(): ?CashSession
    {
        return CashSession::query()
            ->where('status', CashSessionStatus::Open)
            ->orderByDesc('opened_at')
            ->orderByDesc('id')
            ->first();
    }

    public function requireActiveForCash(User $actor): ?CashSession
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $session = CashSession::query()
            ->where('status', CashSessionStatus::Open)
            ->orderByDesc('opened_at')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        if ($session === null) {
            throw ValidationException::withMessages([
                'cash_session' => 'Buka sesi kas terlebih dahulu sebelum mencatat transaksi tunai.',
            ]);
        }

        return $session;
    }

    public function open(User $actor, mixed $openingCash, ?string $notes = null): CashSession
    {
        return DB::transaction(function () use ($actor, $openingCash, $notes): CashSession {
            $existing = CashSession::query()
                ->where('status', CashSessionStatus::Open)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw ValidationException::withMessages([
                    'opening_cash' => 'Masih ada sesi kas terbuka. Tutup sesi tersebut terlebih dahulu.',
                ]);
            }

            $opening = $this->normalizeDecimal($openingCash, 2, 'opening_cash');

            if (bccomp($opening, '0', 2) < 0) {
                throw ValidationException::withMessages([
                    'opening_cash' => 'Saldo awal kas tidak boleh negatif.',
                ]);
            }

            $session = CashSession::create([
                'opened_by' => $actor->getKey(),
                'opened_at' => now(),
                'opening_cash' => $opening,
                'status' => CashSessionStatus::Open,
                'notes' => $this->nullableString($notes),
            ]);

            $this->activityLog->record(
                'cash_session.opened',
                'Sesi kas dibuka.',
                $actor,
                $session,
                ['opening_cash' => $opening],
            );

            return $session->refresh();
        });
    }

    public function close(User $actor, CashSession $session, mixed $countedCash, ?string $notes = null): CashSession
    {
        return DB::transaction(function () use ($actor, $session, $countedCash, $notes): CashSession {
            $locked = CashSession::query()
                ->whereKey($session->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== CashSessionStatus::Open) {
                throw ValidationException::withMessages([
                    'counted_cash' => 'Sesi kas ini sudah ditutup.',
                ]);
            }

            $expected = $this->expectedCash($locked);
            $counted = $this->normalizeDecimal($countedCash, 2, 'counted_cash');

            if (bccomp($counted, '0', 2) < 0) {
                throw ValidationException::withMessages([
                    'counted_cash' => 'Uang fisik yang dihitung tidak boleh negatif.',
                ]);
            }

            $difference = bcsub($counted, $expected, 2);
            $notes = $this->nullableString($notes);

            if (bccomp($difference, '0', 2) !== 0 && $notes === null) {
                throw ValidationException::withMessages([
                    'notes' => 'Catatan wajib diisi jika ada selisih kas.',
                ]);
            }

            $locked->update([
                'status' => CashSessionStatus::Closed,
                'closed_by' => $actor->getKey(),
                'closed_at' => now(),
                'expected_cash_at_close' => $expected,
                'counted_cash' => $counted,
                'cash_difference' => $difference,
                'notes' => $notes,
            ]);

            $this->activityLog->record(
                'cash_session.closed',
                'Sesi kas ditutup.',
                $actor,
                $locked,
                [
                    'expected_cash' => $expected,
                    'counted_cash' => $counted,
                    'cash_difference' => $difference,
                ],
            );

            return $locked->refresh();
        });
    }

    /**
     * @return array{
     *     opening_cash: string,
     *     cash_sales: string,
     *     other_cash_in: string,
     *     cash_refunds: string,
     *     cash_expenses: string,
     *     cash_supplier_payments: string,
     *     cash_supplier_reversals: string,
     *     expected: string
     * }
     */
    public function breakdown(CashSession $session): array
    {
        $opening = $this->money($session->opening_cash);
        $cashSales = $this->sumCashSales($session);
        $supplierReversals = $this->sumCashSupplierReversals($session);
        $cashExpenses = $this->sumCashExpenses($session);
        $supplierPayments = $this->sumCashSupplierPayments($session);

        $expected = bcadd($opening, $cashSales, 2);
        $expected = bcadd($expected, $supplierReversals, 2);
        $expected = bcsub($expected, $cashExpenses, 2);
        $expected = bcsub($expected, $supplierPayments, 2);

        return [
            'opening_cash' => $opening,
            'cash_sales' => $cashSales,
            'other_cash_in' => $supplierReversals,
            'cash_refunds' => '0.00',
            'cash_expenses' => $cashExpenses,
            'cash_supplier_payments' => $supplierPayments,
            'cash_supplier_reversals' => $supplierReversals,
            'expected' => $expected,
        ];
    }

    public function expectedCash(CashSession $session): string
    {
        return $this->breakdown($session)['expected'];
    }

    private function sumCashSales(CashSession $session): string
    {
        $payments = Payment::query()
            ->where('cash_session_id', $session->getKey())
            ->where('confirmation_status', PaymentConfirmationStatus::Confirmed)
            ->whereHas('sale', fn ($query) => $query->where('status', SaleStatus::Completed))
            ->get(['amount']);

        $total = '0.00';

        foreach ($payments as $payment) {
            $total = bcadd($total, $this->money($payment->amount), 2);
        }

        return $total;
    }

    private function sumCashExpenses(CashSession $session): string
    {
        $expenses = Expense::query()
            ->where('cash_session_id', $session->getKey())
            ->where('status', ExpenseStatus::Posted)
            ->get(['amount']);

        $total = '0.00';

        foreach ($expenses as $expense) {
            $total = bcadd($total, $this->money($expense->amount), 2);
        }

        return $total;
    }

    private function sumCashSupplierPayments(CashSession $session): string
    {
        $payments = PurchasePayment::query()
            ->where('cash_session_id', $session->getKey())
            ->where('confirmation_status', PaymentConfirmationStatus::Confirmed)
            ->get(['amount']);

        $total = '0.00';

        foreach ($payments as $payment) {
            $total = bcadd($total, $this->money($payment->amount), 2);
        }

        return $total;
    }

    private function sumCashSupplierReversals(CashSession $session): string
    {
        $reversals = PurchasePaymentReversal::query()
            ->where('cash_session_id', $session->getKey())
            ->get(['amount']);

        $total = '0.00';

        foreach ($reversals as $reversal) {
            $total = bcadd($total, $this->money($reversal->amount), 2);
        }

        return $total;
    }

    private function money(mixed $value): string
    {
        return $this->normalizeDecimal($value, 2);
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
                $field => 'Nilai harus berupa angka yang valid.',
            ]);
        }

        return bcadd($raw, '0', $scale);
    }

    private function nullableString(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
