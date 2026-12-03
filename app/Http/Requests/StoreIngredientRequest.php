<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreIngredientRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'base_unit' => ['required', 'string', 'max:20'],
            'minimum_stock' => ['nullable', 'numeric', 'min:0'],
            'opening_stock' => ['nullable', 'numeric', 'min:0'],
            'opening_unit_cost' => ['nullable', 'numeric', 'min:0'],
            'opening_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'base_unit' => trim((string) $this->input('base_unit')),
            'minimum_stock' => $this->input('minimum_stock') === null || $this->input('minimum_stock') === ''
                ? 0
                : $this->input('minimum_stock'),
            'opening_stock' => $this->input('opening_stock') === null || $this->input('opening_stock') === ''
                ? 0
                : $this->input('opening_stock'),
            'opening_unit_cost' => $this->input('opening_unit_cost') === null || $this->input('opening_unit_cost') === ''
                ? null
                : $this->input('opening_unit_cost'),
            'opening_notes' => trim((string) $this->input('opening_notes')) ?: null,
        ]);
    }
}
