<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductionRequest extends FormRequest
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
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'produced_at' => ['required', 'date'],
            'quantity_produced' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'consumptions' => ['required', 'array', 'min:1', 'max:50'],
            'consumptions.*.stock_item_id' => ['required', 'integer', Rule::exists('stock_items', 'id')],
            'consumptions.*.unit_code' => ['nullable', 'string', 'max:20'],
            'consumptions.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'notes' => trim((string) $this->input('notes')) ?: null,
            'consumptions' => collect($this->input('consumptions', []))
                ->map(fn (mixed $consumption): mixed => is_array($consumption)
                    ? [
                        ...$consumption,
                        'unit_code' => trim((string) ($consumption['unit_code'] ?? '')) ?: null,
                    ]
                    : $consumption)
                ->values()
                ->all(),
        ]);
    }
}
