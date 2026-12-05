@php
    $rawRows = old('consumptions');

    if (! is_array($rawRows) || $rawRows === []) {
        $rawRows = [[
            'stock_item_id' => '',
            'unit_code' => '',
            'quantity' => '',
        ]];
    }

    $selectedProduct = old('product_id');
    $selectedProducedAt = old('produced_at', $defaultProducedAt);

    $ingredientData = $ingredients->mapWithKeys(fn ($ingredient): array => [
        (string) $ingredient->id => [
            'name' => $ingredient->name,
            'base_unit' => $ingredient->base_unit,
            'average_cost' => $ingredient->average_unit_cost !== null ? (string) $ingredient->average_unit_cost : null,
            'units' => $ingredient->units->map(fn ($unit): array => [
                'code' => $unit->unit_code,
                'label' => $unit->unit_label,
                'factor' => (string) $unit->conversion_factor_to_base,
                'is_base_unit' => $unit->is_base_unit,
            ])->values()->all(),
        ],
    ])->all();
@endphp

<form method="POST" action="{{ $formAction }}" class="space-y-4" id="production-form">
    @csrf

    <div>
        <label for="product_id" class="mb-1.5 block text-sm font-medium text-ink">Produk jadi</label>
        <select
            id="product_id"
            name="product_id"
            required
            class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            @error('product_id') aria-invalid="true" @enderror
        >
            <option value="">Pilih produk jadi</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" @selected((string) $selectedProduct === (string) $product->id)>
                    {{ $product->name }}
                    @if ($product->stockItem)
                        · stok {{ rtrim(rtrim(number_format((float) $product->stockItem->current_stock, 4, ',', '.'), '0'), ',') }} {{ $product->stockItem->base_unit }}
                    @endif
                </option>
            @endforeach
        </select>
        @error('product_id')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
        @if ($products->isEmpty())
            <p class="mt-1.5 text-sm text-muted">
                Belum ada produk dengan mode stok produk jadi. Ubah mode pelacakan produk terlebih dahulu.
            </p>
        @endif
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        <x-input
            name="produced_at"
            label="Waktu produksi"
            type="datetime-local"
            :value="$selectedProducedAt"
            required
        />

        <x-input
            name="quantity_produced"
            label="Jumlah hasil produksi"
            type="number"
            step="0.0001"
            min="0.0001"
            :value="old('quantity_produced')"
            required
        />
    </div>

    <div>
        <label for="notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan</label>
        <textarea
            id="notes"
            name="notes"
            rows="3"
            maxlength="2000"
            class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            placeholder="Opsional"
        >{{ old('notes') }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <section class="space-y-3">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold">Bahan yang dipakai</h2>
                <p class="mt-1 text-sm text-muted">Masukkan jumlah aktual. Biaya bahan dihitung dari rata-rata biaya tersimpan.</p>
            </div>
            <button type="button" id="add-consumption" class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-xl border border-stone-200 bg-white px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                Tambah bahan
            </button>
        </div>

        @error('consumptions')
            <p class="text-sm text-red-700">{{ $message }}</p>
        @enderror

        <div id="consumption-rows" class="space-y-3">
            @foreach ($rawRows as $index => $row)
                <div class="consumption-row rounded-3xl border border-stone-200 bg-white p-4" data-row>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Bahan</label>
                            <select name="consumptions[{{ $index }}][stock_item_id]" class="consumption-stock-item block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                <option value="">Pilih bahan</option>
                                @foreach ($ingredients as $ingredient)
                                    <option value="{{ $ingredient->id }}" @selected((string) ($row['stock_item_id'] ?? '') === (string) $ingredient->id)>
                                        {{ $ingredient->name }} · {{ $ingredient->base_unit }}
                                    </option>
                                @endforeach
                            </select>
                            @error("consumptions.{$index}.stock_item_id")
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-ink">Jumlah</label>
                            <input
                                name="consumptions[{{ $index }}][quantity]"
                                type="number"
                                value="{{ $row['quantity'] ?? '' }}"
                                required
                                min="0.0001"
                                step="0.0001"
                                class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                            >
                            @error("consumptions.{$index}.quantity")
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-ink">Satuan</label>
                            <select name="consumptions[{{ $index }}][unit_code]" class="consumption-unit block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" data-selected-unit="{{ $row['unit_code'] ?? '' }}"></select>
                            @error("consumptions.{$index}.unit_code")
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <p class="consumption-hint mt-3 text-xs text-muted"></p>

                    <div class="mt-3 border-t border-stone-100 pt-3">
                        <button type="button" class="remove-consumption inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                            Hapus bahan
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="flex flex-wrap gap-2 pt-2">
        <x-primary-button>Simpan produksi</x-primary-button>
        <a href="{{ route('production.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
            Batal
        </a>
    </div>
</form>

<template id="consumption-template">
    <div class="consumption-row rounded-3xl border border-stone-200 bg-white p-4" data-row>
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-sm font-medium text-ink">Bahan</label>
                <select name="consumptions[__INDEX__][stock_item_id]" class="consumption-stock-item block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                    <option value="">Pilih bahan</option>
                    @foreach ($ingredients as $ingredient)
                        <option value="{{ $ingredient->id }}">{{ $ingredient->name }} · {{ $ingredient->base_unit }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink">Jumlah</label>
                <input
                    name="consumptions[__INDEX__][quantity]"
                    type="number"
                    value=""
                    required
                    min="0.0001"
                    step="0.0001"
                    class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                >
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink">Satuan</label>
                <select name="consumptions[__INDEX__][unit_code]" class="consumption-unit block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" data-selected-unit=""></select>
            </div>
        </div>

        <p class="consumption-hint mt-3 text-xs text-muted"></p>

        <div class="mt-3 border-t border-stone-100 pt-3">
            <button type="button" class="remove-consumption inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                Hapus bahan
            </button>
        </div>
    </div>
</template>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ingredientData = @json($ingredientData);
        const container = document.getElementById('consumption-rows');
        const template = document.getElementById('consumption-template');
        const addButton = document.getElementById('add-consumption');
        let nextIndex = {{ count($rawRows) }};

        const formatNumber = function (value, digits) {
            return new Intl.NumberFormat('id-ID', {
                maximumFractionDigits: digits,
            }).format(value);
        };

        const hydrateUnit = function (row, preferredUnit) {
            const stockSelect = row.querySelector('.consumption-stock-item');
            const unitSelect = row.querySelector('.consumption-unit');
            const hint = row.querySelector('.consumption-hint');
            const selectedStock = ingredientData[stockSelect.value] ?? null;
            const selectedUnit = preferredUnit || unitSelect.value;

            unitSelect.innerHTML = '';

            if (! selectedStock) {
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Pilih bahan dahulu';
                unitSelect.appendChild(placeholder);
                hint.textContent = '';
                return;
            }

            selectedStock.units.forEach(function (unit) {
                const option = document.createElement('option');
                option.value = unit.code;
                option.textContent = unit.label;
                option.selected = unit.code === selectedUnit;
                unitSelect.appendChild(option);
            });

            if (! unitSelect.value && selectedStock.base_unit) {
                unitSelect.value = selectedStock.base_unit;
            }

            const unit = selectedStock.units.find(function (item) {
                return item.code === unitSelect.value;
            });

            const costText = selectedStock.average_cost === null
                ? 'Biaya rata-rata belum diketahui.'
                : 'Rata-rata biaya Rp ' + formatNumber(selectedStock.average_cost, 6) + ' / ' + selectedStock.base_unit + '.';

            hint.textContent = unit
                ? '1 ' + unit.label + ' = ' + formatNumber(unit.factor, 4) + ' ' + selectedStock.base_unit + '. ' + costText
                : costText;
        };

        const bindRow = function (row) {
            const stockSelect = row.querySelector('.consumption-stock-item');
            const unitSelect = row.querySelector('.consumption-unit');
            const removeButton = row.querySelector('.remove-consumption');

            stockSelect.addEventListener('change', function () {
                hydrateUnit(row, null);
            });

            unitSelect.addEventListener('change', function () {
                hydrateUnit(row, unitSelect.value);
            });

            removeButton.addEventListener('click', function () {
                const rows = container.querySelectorAll('.consumption-row');

                if (rows.length <= 1) {
                    return;
                }

                row.remove();
            });

            hydrateUnit(row, unitSelect.dataset.selectedUnit);
        };

        container.querySelectorAll('.consumption-row').forEach(bindRow);

        addButton.addEventListener('click', function () {
            const wrapper = document.createElement('div');
            wrapper.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
            const row = wrapper.firstElementChild;

            nextIndex += 1;
            container.appendChild(row);
            bindRow(row);
        });
    });
</script>
