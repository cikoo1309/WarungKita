<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'payments' => ['required', 'array', 'min:1', 'max:5'],
            'payments.*.method' => ['required', 'string', Rule::in(array_column(PaymentMethod::cases(), 'value'))],
            'payments.*.amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'payments.*.amount_received' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'payments.*.reference_number' => ['nullable', 'string', 'max:100'],
            'payments.*.confirmed' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'idempotency_key' => trim((string) $this->input('idempotency_key')),
            'notes' => trim((string) $this->input('notes')) ?: null,
            'items' => collect($this->input('items', []))
                ->map(fn (mixed $item): mixed => is_array($item)
                    ? ['product_id' => $item['product_id'] ?? null, 'quantity' => $item['quantity'] ?? null]
                    : $item)
                ->values()
                ->all(),
            'payments' => collect($this->input('payments', []))
                ->map(fn (mixed $payment): mixed => is_array($payment)
                    ? [
                        ...$payment,
                        'method' => trim((string) ($payment['method'] ?? '')),
                        'reference_number' => trim((string) ($payment['reference_number'] ?? '')) ?: null,
                    ]
                    : $payment)
                ->values()
                ->all(),
        ]);
    }
}
