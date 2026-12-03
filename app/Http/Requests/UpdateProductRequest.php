<?php

namespace App\Http\Requests;

use App\Enums\ProductTrackingMode;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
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
            'category_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $category = Category::query()->find($value);

                    if ($category === null) {
                        $fail('Kategori tidak ditemukan.');

                        return;
                    }

                    $product = $this->route('product');

                    if ($product instanceof Product && $product->category_id === $category->getKey()) {
                        return;
                    }

                    if (! $category->is_active) {
                        $fail('Kategori nonaktif tidak dapat dipakai untuk produk.');
                    }
                },
            ],
            'sku' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('products', 'sku')->ignore($this->route('product')),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'stock_tracking_mode' => ['required', Rule::enum(ProductTrackingMode::class)],
            'base_unit' => [
                'nullable',
                'string',
                'max:20',
                'required_if:stock_tracking_mode,'.ProductTrackingMode::FinishedStock->value,
            ],
            'minimum_stock' => ['nullable', 'numeric', 'min:0'],
            'is_available' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $sku = trim((string) $this->input('sku'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'sku' => $sku === '' ? null : Str::upper($sku),
            'base_unit' => trim((string) $this->input('base_unit')) ?: null,
            'minimum_stock' => $this->input('minimum_stock') === null || $this->input('minimum_stock') === ''
                ? 0
                : $this->input('minimum_stock'),
            'is_available' => $this->boolean('is_available'),
        ]);
    }
}
