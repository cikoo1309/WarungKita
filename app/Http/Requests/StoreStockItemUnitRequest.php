<?php

namespace App\Http\Requests;

use App\Models\StockItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreStockItemUnitRequest extends FormRequest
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
            'unit_code' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $stockItem = $this->route('stockItem');

                    if (! $stockItem instanceof StockItem) {
                        return;
                    }

                    if ($stockItem->units()->where('unit_code', trim((string) $value))->exists()) {
                        $fail('Kode satuan sudah dipakai untuk bahan ini.');
                    }
                },
            ],
            'unit_label' => ['required', 'string', 'max:50'],
            'conversion_factor_to_base' => ['required', 'numeric', 'gt:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'unit_code' => trim((string) $this->input('unit_code')),
            'unit_label' => trim((string) $this->input('unit_label')),
        ]);
    }
}
