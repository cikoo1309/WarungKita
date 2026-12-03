<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseRequest extends FormRequest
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
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')->where('is_active', true),
            ],
            'purchased_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.stock_item_id' => ['required', 'integer', Rule::exists('stock_items', 'id')],
            'items.*.unit_code' => ['nullable', 'string', 'max:20'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'items.*.unit_cost' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'supplier_id' => $this->input('supplier_id') === null || $this->input('supplier_id') === ''
                ? null
                : $this->input('supplier_id'),
            'notes' => trim((string) $this->input('notes')) ?: null,
            'items' => collect($this->input('items', []))
                ->map(fn (mixed $item): mixed => is_array($item)
                    ? [
                        ...$item,
                        'unit_code' => trim((string) ($item['unit_code'] ?? '')) ?: null,
                    ]
                    : $item)
                ->values()
                ->all(),
        ]);
    }
}
