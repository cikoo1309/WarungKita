@extends('layouts.app')

@section('title', 'Detail Stok')

@section('content')
    @php
        $canManage = auth()->user()->isAdmin();
        $isIngredient = $stockItem->type === \App\Enums\StockItemType::Ingredient;
        $activeUnits = $stockItem->units->where('is_active', true);
        $isLow = (float) $stockItem->minimum_stock > 0
            && (float) $stockItem->current_stock <= (float) $stockItem->minimum_stock;
        $isEmpty = (float) $stockItem->current_stock <= 0;
    @endphp

    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ route('inventory.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                    ← Kembali ke stok
                </a>
                <h1 class="mt-2 truncate text-2xl font-bold tracking-tight">{{ $stockItem->name }}</h1>
                <p class="mt-1 text-sm text-muted">
                    {{ $stockItem->type->label() }}
                    @if ($stockItem->product)
                        · {{ $stockItem->product->name }}
                    @endif
                </p>
            </div>

            @if ($canManage && $isIngredient)
                <a href="{{ route('ingredients.edit', $stockItem) }}" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
                    Edit
                </a>
            @endif
        </div>

        <x-card>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-muted">Stok saat ini</p>
                    <p class="mt-2 text-3xl font-bold">
                        <x-quantity :value="$stockItem->current_stock" :unit="$stockItem->base_unit" />
                    </p>
                    <p class="mt-1 text-sm text-muted">
                        Minimum <x-quantity :value="$stockItem->minimum_stock" :unit="$stockItem->base_unit" />
                    </p>
                </div>

                <div class="flex flex-col items-end gap-2">
                    @if (! $stockItem->is_active)
                        <x-badge variant="neutral">Nonaktif</x-badge>
                    @elseif ($isEmpty)
                        <x-badge variant="danger">Habis</x-badge>
                    @elseif ($isLow)
                        <x-badge variant="warning">Menipis</x-badge>
                    @else
                        <x-badge variant="success">Tersedia</x-badge>
                    @endif
                    <x-badge variant="info">{{ $stockItem->movements_count }} pergerakan</x-badge>
                </div>
            </div>
        </x-card>

        <x-card>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold">Satuan</h2>
                <span class="text-xs text-muted">Dasar: {{ $stockItem->base_unit }}</span>
            </div>

            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($stockItem->units as $unit)
                    <span class="inline-flex items-center gap-2 rounded-full bg-canvas px-3 py-1.5 text-xs font-semibold text-stone-700 ring-1 ring-inset ring-stone-200">
                        {{ $unit->unit_label }}
                        <span class="font-normal text-muted">
                            @if ($unit->is_base_unit)
                                dasar
                            @else
                                ×<x-quantity :value="$unit->conversion_factor_to_base" />
                            @endif
                        </span>
                        @if (! $unit->is_active)
                            <span class="text-red-700">nonaktif</span>
                        @endif
                    </span>
                @endforeach
            </div>

            @if ($canManage && $stockItem->is_active)
                <form method="POST" action="{{ route('inventory.units.store', $stockItem) }}" class="mt-4 grid gap-3 border-t border-stone-100 pt-4 sm:grid-cols-4">
                    @csrf

                    <div>
                        <label for="unit_code" class="mb-1.5 block text-sm font-medium text-ink">Kode</label>
                        <input id="unit_code" name="unit_code" value="{{ old('unit_code') }}" required maxlength="20" placeholder="kg" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                        @error('unit_code') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="unit_label" class="mb-1.5 block text-sm font-medium text-ink">Label</label>
                        <input id="unit_label" name="unit_label" value="{{ old('unit_label') }}" required maxlength="50" placeholder="Kilogram" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                        @error('unit_label') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="conversion_factor_to_base" class="mb-1.5 block text-sm font-medium text-ink">Faktor</label>
                        <input id="conversion_factor_to_base" name="conversion_factor_to_base" type="number" value="{{ old('conversion_factor_to_base') }}" required min="0.0001" step="0.0001" placeholder="1000" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                        @error('conversion_factor_to_base') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-end">
                        <x-primary-button class="w-full">Tambah satuan</x-primary-button>
                    </div>
                </form>
            @endif
        </x-card>

        @if (! $stockItem->is_active)
            <x-alert variant="warning">
                Item ini nonaktif. Aktifkan kembali lewat Edit sebelum mencatat pergerakan stok.
            </x-alert>
        @endif

        @if ($canManage && $stockItem->is_active)
            @if ($stockItem->movements_count === 0)
                <x-card>
                    <h2 class="text-base font-semibold">Catat saldo awal</h2>
                    <p class="mt-1 text-sm text-muted">Saldo awal hanya dapat dicatat satu kali. Setelah itu gunakan penyesuaian.</p>

                    <form method="POST" action="{{ route('inventory.opening.store', $stockItem) }}" class="mt-4 space-y-3">
                        @csrf

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label for="opening_quantity" class="mb-1.5 block text-sm font-medium text-ink">Jumlah</label>
                                <input id="opening_quantity" name="quantity" type="number" value="{{ old('quantity') }}" required min="0.0001" step="0.0001" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                @error('quantity') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="opening_unit_code" class="mb-1.5 block text-sm font-medium text-ink">Satuan</label>
                                <select id="opening_unit_code" name="unit_code" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                    @foreach ($activeUnits as $unit)
                                        <option value="{{ $unit->unit_code }}" @selected(old('unit_code', $stockItem->base_unit) === $unit->unit_code)>{{ $unit->unit_label }}</option>
                                    @endforeach
                                </select>
                                @error('unit_code') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="opening_unit_cost" class="mb-1.5 block text-sm font-medium text-ink">Biaya per satuan</label>
                                <input id="opening_unit_cost" name="unit_cost" type="number" value="{{ old('unit_cost') }}" min="0" step="0.000001" placeholder="Opsional" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                @error('unit_cost') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="opening_notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan</label>
                            <textarea id="opening_notes" name="notes" rows="2" maxlength="2000" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Opsional">{{ old('notes') }}</textarea>
                            @error('notes') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>

                        <x-primary-button>Simpan saldo awal</x-primary-button>
                    </form>
                </x-card>
            @endif

            <x-card>
                <h2 class="text-base font-semibold">Penyesuaian stok</h2>
                <p class="mt-1 text-sm text-muted">Catat koreksi hitung, kerusakan, kedaluwarsa, atau pemakaian internal.</p>

                <form method="POST" action="{{ route('inventory.adjustments.store', $stockItem) }}" class="mt-4 space-y-3">
                    @csrf

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="adjust_direction" class="mb-1.5 block text-sm font-medium text-ink">Arah</label>
                            <select id="adjust_direction" name="direction" required class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                <option value="in" @selected(old('direction') === 'in')>Tambah stok</option>
                                <option value="out" @selected(old('direction') === 'out')>Kurangi stok</option>
                            </select>
                            @error('direction') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="adjust_quantity" class="mb-1.5 block text-sm font-medium text-ink">Jumlah</label>
                            <input id="adjust_quantity" name="quantity" type="number" value="{{ old('quantity') }}" required min="0.0001" step="0.0001" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                            @error('quantity') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="adjust_unit_code" class="mb-1.5 block text-sm font-medium text-ink">Satuan</label>
                            <select id="adjust_unit_code" name="unit_code" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                @foreach ($activeUnits as $unit)
                                    <option value="{{ $unit->unit_code }}" @selected(old('unit_code', $stockItem->base_unit) === $unit->unit_code)>{{ $unit->unit_label }}</option>
                                @endforeach
                            </select>
                            @error('unit_code') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="reason_code" class="mb-1.5 block text-sm font-medium text-ink">Alasan</label>
                            <select id="reason_code" name="reason_code" required class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                @foreach (\App\Enums\StockAdjustmentReason::cases() as $reason)
                                    <option value="{{ $reason->value }}" @selected(old('reason_code') === $reason->value)>{{ $reason->label() }}</option>
                                @endforeach
                            </select>
                            @error('reason_code') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="adjust_notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan</label>
                        <textarea id="adjust_notes" name="notes" rows="2" maxlength="2000" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Wajib untuk alasan lainnya">{{ old('notes') }}</textarea>
                        @error('notes') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <x-primary-button>Simpan penyesuaian</x-primary-button>
                </form>
            </x-card>

            @if ($isIngredient)
                <x-card>
                    <h2 class="text-base font-semibold">Catat konsumsi</h2>
                    <p class="mt-1 text-sm text-muted">Kurangi stok bahan karena pemakaian operasional.</p>

                    <form method="POST" action="{{ route('inventory.consumptions.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="stock_item_id" value="{{ $stockItem->id }}">

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="consume_quantity" class="mb-1.5 block text-sm font-medium text-ink">Jumlah</label>
                                <input id="consume_quantity" name="quantity" type="number" value="{{ old('quantity') }}" required min="0.0001" step="0.0001" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                @error('quantity') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="consume_unit_code" class="mb-1.5 block text-sm font-medium text-ink">Satuan</label>
                                <select id="consume_unit_code" name="unit_code" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                    @foreach ($activeUnits as $unit)
                                        <option value="{{ $unit->unit_code }}" @selected(old('unit_code', $stockItem->base_unit) === $unit->unit_code)>{{ $unit->unit_label }}</option>
                                    @endforeach
                                </select>
                                @error('unit_code') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="consume_notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan</label>
                            <textarea id="consume_notes" name="notes" rows="2" maxlength="2000" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Opsional">{{ old('notes') }}</textarea>
                            @error('notes') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>

                        <x-primary-button>Simpan konsumsi</x-primary-button>
                    </form>
                </x-card>
            @endif
        @endif

        <x-card>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Riwayat pergerakan</h2>
                    <p class="mt-1 text-sm text-muted">50 pergerakan terbaru.</p>
                </div>
                @if ($canManage)
                    <a href="{{ route('inventory.reconcile') }}" class="text-sm font-semibold text-ink underline decoration-sage decoration-2 underline-offset-4">
                        Rekonsiliasi
                    </a>
                @endif
            </div>

            @if ($stockItem->movements->isEmpty())
                <p class="mt-4 rounded-2xl bg-canvas px-4 py-6 text-center text-sm text-muted">Belum ada pergerakan stok.</p>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($stockItem->movements as $movement)
                        @php
                            $isNegative = (float) $movement->quantity_delta < 0;
                        @endphp

                        <div class="rounded-2xl border border-stone-100 px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-badge variant="info">{{ $movement->movement_type->label() }}</x-badge>
                                        @if ($movement->reason_code)
                                            <span class="text-xs font-medium text-muted">{{ $movement->reason_code->label() }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-2 text-xs text-muted">
                                        {{ $movement->created_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                                        · {{ $movement->user?->name ?? 'Pengguna dihapus' }}
                                    </p>
                                    @if ($movement->notes)
                                        <p class="mt-1 text-sm leading-6 text-muted">{{ $movement->notes }}</p>
                                    @endif
                                </div>

                                <div class="shrink-0 text-right">
                                    <p class="font-semibold {{ $isNegative ? 'text-red-700' : 'text-emerald-700' }}">
                                        {{ $isNegative ? '' : '+' }}<x-quantity :value="$movement->quantity_delta" />
                                    </p>
                                    <p class="mt-0.5 text-xs text-muted">
                                        Saldo <x-quantity :value="$movement->balance_after" :unit="$stockItem->base_unit" />
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
@endsection
