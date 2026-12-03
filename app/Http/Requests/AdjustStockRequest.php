<?php

namespace App\Http\Requests;

use App\Enums\StockAdjustmentReason;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_code' => ['nullable', 'string', 'max:20'],
            'reason_code' => ['required', Rule::enum(StockAdjustmentReason::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['reason_code', 'notes'])) {
                    return;
                }

                $reason = StockAdjustmentReason::tryFrom((string) $this->input('reason_code'));

                if ($reason?->requiresNotes() && trim((string) $this->input('notes')) === '') {
                    $validator->errors()->add('notes', 'Catatan wajib diisi untuk alasan lainnya.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'unit_code' => trim((string) $this->input('unit_code')) ?: null,
            'notes' => trim((string) $this->input('notes')) ?: null,
        ]);
    }
}
