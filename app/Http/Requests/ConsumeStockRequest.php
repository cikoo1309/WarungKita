<?php

namespace App\Http\Requests;

use App\Enums\StockItemType;
use App\Models\StockItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ConsumeStockRequest extends FormRequest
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
            'stock_item_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $stockItem = StockItem::query()->find($value);

                    if ($stockItem === null) {
                        $fail('Bahan tidak ditemukan.');

                        return;
                    }

                    if ($stockItem->type !== StockItemType::Ingredient) {
                        $fail('Konsumsi hanya dapat dicatat untuk bahan.');

                        return;
                    }

                    if (! $stockItem->is_active) {
                        $fail('Bahan tidak aktif.');
                    }
                },
            ],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_code' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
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
