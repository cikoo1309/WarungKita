@php
    $isEdit = $purchase !== null;
    $formAction = $isEdit ? route('purchases.update', $purchase) : route('purchases.store');
    $rawRows = old('items');

    if (! is_array($rawRows) || $rawRows === []) {
        $rawRows = $isEdit
            ? $purchase->items->map(fn ($item): array => [
                'stock_item_id' => $item->stock_item_id,
                'unit_code' => $item->input_unit_code,
                'quantity' => (string) $item->input_quantity,
                'unit_cost' => (string) $item->unit_cost_input,
            ])->all()
            : [[
                'stock_item_id' => '',
                'unit_code' => '',
                'quantity' => '1',
                'unit_cost' => '',
            ]];
    }

    $selectedPurchasedAt = old(
        'purchased_at',
        $isEdit
            ? $purchase->purchased_at->timezone($businessTimezone)->format('Y-m-d\TH:i')
            : $defaultPurchasedAt,
    );

    $selectedSupplier = old('supplier_id', $purchase?->supplier_id);

    $stockData = $stockItems->mapWithKeys(fn ($stockItem): array => [
        (string) $stockItem->id => [
            'name' => $stockItem->name,
            'base_unit' => $stockItem->base_unit,
            'units' => $stockItem->units->map(fn ($unit): array => [
                'code' => $unit->unit_code,
                'label' => $unit->unit_label,
                'factor' => (string) $unit->conversion_factor_to_base,
                'is_base_unit' => $unit->is_base_unit,
            ])->values()->all(),
        ],
    ])->all();
@endphp

<form method="POST" action="{{ $formAction }}" class="space-y-4" id="purchase-form">
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <label for="supplier_id" class="mb-1.5 block text-sm font-medium text-ink">Pemasok</label>
        <select
            id="supplier_id"
            name="supplier_id"
            class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            @error('supplier_id') aria-invalid="true" @enderror
        >
            <option value="">Tanpa pemasok</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((string) $selectedSupplier === (string) $supplier->id)>
                    {{ $supplier->name }}{{ $supplier->is_active ? '' : ' (nonaktif)' }}
                </option>
            @endforeach
        </select>
        @error('supplier_id')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <x-input
        name="purchased_at"
        label="Waktu pembelian"
        type="datetime-local"
        :value="$selectedPurchasedAt"
        required
    />

    <div>
        <label for="notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan</label>
        <textarea
            id="notes"
            name="notes"
            rows="3"
            maxlength="2000"
            class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            placeholder="Opsional, misalnya nomor faktur supplier"
        >{{ old('notes', $purchase?->notes) }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <section class="space-y-3">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold">Item pembelian</h2>
                <p class="mt-1 text-sm text-muted">Harga dan konversi dihitung ulang oleh server saat disimpan.</p>
            </div>
            <button type="button" id="add-purchase-item" class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-xl border border-stone-200 bg-white px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                Tambah item
            </button>
        </div>

        @error('items')
            <p class="text-sm text-red-700">{{ $message }}</p>
        @enderror

        <div id="purchase-items" class="space-y-3">
            @foreach ($rawRows as $index => $row)
                <div class="purchase-item-row rounded-3xl border border-stone-200 bg-white p-4" data-row>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Item</label>
                            <select name="items[{{ $index }}][stock_item_id]" class="purchase-stock-item block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                <option value="">Pilih bahan atau produk</option>
                                @foreach ($stockItems as $stockItem)
                                    <option value="{{ $stockItem->id }}" @selected((string) ($row['stock_item_id'] ?? '') === (string) $stockItem->id)>
                                        {{ $stockItem->name }} · {{ $stockItem->base_unit }}
                                    </option>
                                @endforeach
                            </select>
                            @error("items.{$index}.stock_item_id")
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-ink">Jumlah</label>
                            <input
                                name="items[{{ $index }}][quantity]"
                                type="number"
                                value="{{ $row['quantity'] ?? '' }}"
                                required
                                min="0.0001"
                                step="0.0001"
                                class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                            >
                            @error("items.{$index}.quantity")
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-ink">Satuan</label>
                            <select name="items[{{ $index }}][unit_code]" class="purchase-unit block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" data-selected-unit="{{ $row['unit_code'] ?? '' }}"></select>
                            @error("items.{$index}.unit_code")
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Harga per satuan</label>
                            <input
                                name="items[{{ $index }}][unit_cost]"
                                type="number"
                                value="{{ $row['unit_cost'] ?? '' }}"
                                required
                                min="0.01"
                                step="0.01"
                                class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                            >
                            @error("items.{$index}.unit_cost")
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                            <p class="purchase-unit-hint mt-1.5 text-xs text-muted"></p>
                        </div>
                    </div>

                    <div class="mt-3 border-t border-stone-100 pt-3">
                        <button type="button" class="remove-purchase-item inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                            Hapus item
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="flex flex-wrap gap-2 pt-2">
        <x-primary-button>Simpan draf</x-primary-button>
        <a href="{{ $isEdit ? route('purchases.show', $purchase) : route('purchases.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
            Batal
        </a>
    </div>
</form>

<template id="purchase-item-template">
    <div class="purchase-item-row rounded-3xl border border-stone-200 bg-white p-4" data-row>
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-sm font-medium text-ink">Item</label>
                <select name="items[__INDEX__][stock_item_id]" class="purchase-stock-item block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                    <option value="">Pilih bahan atau produk</option>
                    @foreach ($stockItems as $stockItem)
                        <option value="{{ $stockItem->id }}">{{ $stockItem->name }} · {{ $stockItem->base_unit }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink">Jumlah</label>
                <input
                    name="items[__INDEX__][quantity]"
                    type="number"
                    value="1"
                    required
                    min="0.0001"
                    step="0.0001"
                    class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                >
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink">Satuan</label>
                <select name="items[__INDEX__][unit_code]" class="purchase-unit block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" data-selected-unit=""></select>
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-sm font-medium text-ink">Harga per satuan</label>
                <input
                    name="items[__INDEX__][unit_cost]"
                    type="number"
                    value=""
                    required
                    min="0.01"
                    step="0.01"
                    class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                >
                <p class="purchase-unit-hint mt-1.5 text-xs text-muted"></p>
            </div>
        </div>

        <div class="mt-3 border-t border-stone-100 pt-3">
            <button type="button" class="remove-purchase-item inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                Hapus item
            </button>
        </div>
    </div>
</template>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const stockData = @json($stockData);
        const container = document.getElementById('purchase-items');
        const template = document.getElementById('purchase-item-template');
        const addButton = document.getElementById('add-purchase-item');
        let nextIndex = {{ count($rawRows) }};

        const hydrateUnit = function (row, preferredUnit) {
            const stockSelect = row.querySelector('.purchase-stock-item');
            const unitSelect = row.querySelector('.purchase-unit');
            const hint = row.querySelector('.purchase-unit-hint');
            const selectedStock = stockData[stockSelect.value] ?? null;
            const selectedUnit = preferredUnit || unitSelect.value;

            unitSelect.innerHTML = '';

            if (! selectedStock) {
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Pilih item dahulu';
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

            hint.textContent = unit
                ? '1 ' + unit.label + ' = ' + unit.factor + ' ' + selectedStock.base_unit
                : '';
        };

        const bindRow = function (row) {
            const stockSelect = row.querySelector('.purchase-stock-item');
            const unitSelect = row.querySelector('.purchase-unit');
            const removeButton = row.querySelector('.remove-purchase-item');

            stockSelect.addEventListener('change', function () {
                hydrateUnit(row, null);
            });

            unitSelect.addEventListener('change', function () {
                hydrateUnit(row, unitSelect.value);
            });

            removeButton.addEventListener('click', function () {
                const rows = container.querySelectorAll('.purchase-item-row');

                if (rows.length <= 1) {
                    return;
                }

                row.remove();
            });

            hydrateUnit(row, unitSelect.dataset.selectedUnit);
        };

        container.querySelectorAll('.purchase-item-row').forEach(bindRow);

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
