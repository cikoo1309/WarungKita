<?php

namespace App\Services;

use App\Enums\ExpenseStatus;
use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    public function __construct(
        private CashSessionService $cashSessions,
        private ActivityLogService $activityLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Expense
    {
        return DB::transaction(function () use ($actor, $data): Expense {
            $category = ExpenseCategory::query()
                ->whereKey($data['expense_category_id'] ?? null)
                ->first();

            if ($category === null || ! $category->is_active) {
                throw ValidationException::withMessages([
                    'expense_category_id' => 'Kategori pengeluaran tidak aktif.',
                ]);
            }

            $amount = $this->normalizeDecimal($data['amount'] ?? null, 2, 'amount');

            if (bccomp($amount, '0', 2) <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pengeluaran harus lebih dari nol.',
                ]);
            }

            $description = trim((string) ($data['description'] ?? ''));

            if ($description === '') {
                throw ValidationException::withMessages([
                    'description' => 'Keterangan pengeluaran wajib diisi.',
                ]);
            }

            $method = PaymentMethod::tryFrom(trim((string) ($data['payment_method'] ?? '')));

            if ($method === null) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Metode pembayaran tidak dikenal.',
                ]);
            }

            $paidAt = $this->toUtc($data['paid_at'] ?? now());
            $expenseDate = $this->toBusinessDate($data['expense_date'] ?? $paidAt);
            $cashSession = $method->isCash()
                ? $this->cashSessions->requireActiveForCash($actor)
                : null;

            $expense = Expense::create([
                'expense_category_id' => $category->getKey(),
                'user_id' => $actor->getKey(),
                'cash_session_id' => $cashSession?->getKey(),
                'description' => $description,
                'amount' => $amount,
                'expense_date' => $expenseDate,
                'paid_at' => $paidAt,
                'payment_method' => $method,
                'status' => ExpenseStatus::Posted,
                'notes' => $this->nullableString($data['notes'] ?? null),
            ]);

            $this->activityLog->record(
                'expense.created',
                "Pengeluaran {$expense->getKey()} dicatat.",
                $actor,
                $expense,
                [
                    'amount' => $amount,
                    'payment_method' => $method->value,
                    'cash_session_id' => $cashSession?->getKey(),
                ],
            );

            return $expense->refresh()->load(['category', 'user', 'cashSession']);
        });
    }

    public function void(User $actor, Expense $expense, string $reason): Expense
    {
        return DB::transaction(function () use ($actor, $expense, $reason): Expense {
            $locked = Expense::query()
                ->whereKey($expense->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== ExpenseStatus::Posted) {
                throw ValidationException::withMessages([
                    'reason' => 'Pengeluaran ini sudah dibatalkan.',
                ]);
            }

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'Alasan pembatalan wajib diisi.',
                ]);
            }

            $locked->update([
                'status' => ExpenseStatus::Void,
                'voided_at' => now(),
                'voided_by' => $actor->getKey(),
                'void_reason' => $reason,
            ]);

            $this->activityLog->record(
                'expense.voided',
                "Pengeluaran {$locked->getKey()} dibatalkan.",
                $actor,
                $locked,
                ['reason' => $reason],
            );

            return $locked->refresh()->load(['category', 'user', 'voidedBy:id,name']);
        });
    }

    public function createCategory(User $actor, string $name, bool $isActive = true): ExpenseCategory
    {
        $category = ExpenseCategory::create([
            'name' => trim($name),
            'is_active' => $isActive,
        ]);

        $this->activityLog->record(
            'expense_category.created',
            "Kategori pengeluaran {$category->name} dibuat.",
            $actor,
            $category,
        );

        return $category->refresh();
    }

    public function updateCategory(User $actor, ExpenseCategory $category, string $name, bool $isActive): ExpenseCategory
    {
        $category->update([
            'name' => trim($name),
            'is_active' => $isActive,
        ]);

        $this->activityLog->record(
            'expense_category.updated',
            "Kategori pengeluaran {$category->name} diperbarui.",
            $actor,
            $category,
        );

        return $category->refresh();
    }

    public function toggleCategory(User $actor, ExpenseCategory $category): ExpenseCategory
    {
        $category->update(['is_active' => ! $category->is_active]);

        $this->activityLog->record(
            'expense_category.status_changed',
            "Status kategori pengeluaran {$category->name} diubah.",
            $actor,
            $category,
            ['is_active' => $category->is_active],
        );

        return $category->refresh();
    }

    private function toUtc(mixed $value): Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->utc();
        }

        $timezone = (string) config('dapurkita.business_timezone');

        return Carbon::parse((string) $value, $timezone)->utc();
    }

    private function toBusinessDate(mixed $value): string
    {
        $timezone = (string) config('dapurkita.business_timezone');

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->timezone($timezone)->toDateString();
        }

        return Carbon::parse((string) $value, $timezone)->toDateString();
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

    private function nullableString(mixed $value): ?string
    {
        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
