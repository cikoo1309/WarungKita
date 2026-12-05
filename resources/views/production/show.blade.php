@extends('layouts.app')

@section('title', 'Detail Produksi')

@section('content')
    @php
        $isPosted = $batch->status === \App\Enums\ProductionStatus::Posted;
        $isReversed = $batch->status === \App\Enums\ProductionStatus::Reversed;
        $costVariant = match ($batch->cost_status) {
            \App\Enums\CostStatus::Known => 'success',
            \App\Enums\CostStatus::Estimated => 'warning',
            default => 'neutral',
        };
    @endphp

    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ route('production.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                    ← Kembali ke produksi
                </a>
                <h1 class="mt-2 truncate text-2xl font-bold tracking-tight">{{ $batch->product?->name ?? 'Produk tidak ditemukan' }}</h1>
                <p class="mt-1 text-sm text-muted">
                    Produksi #{{ $batch->id }}
                    · {{ $batch->produced_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-badge :variant="$isPosted ? 'success' : 'danger'">{{ $batch->status->label() }}</x-badge>
            <x-badge :variant="$costVariant">{{ $batch->cost_status->label() }}</x-badge>
            <x-badge variant="info">{{ $batch->consumptions->count() }} bahan</x-badge>
        </div>

        <x-card>
            <dl class="grid grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs text-muted">Jumlah dihasilkan</dt>
                    <dd class="mt-1 text-2xl font-bold">
                        <x-quantity :value="$batch->quantity_produced" :unit="$batch->outputStockItem?->base_unit" />
                    </dd>
                </div>
                <div class="text-right">
                    <dt class="text-xs text-muted">Biaya bahan</dt>
                    <dd class="mt-1 text-2xl font-bold">
                        @if ($batch->total_material_cost !== null)
                            <x-money :value="$batch->total_material_cost" />
                        @else
                            <span class="text-muted">Belum diketahui</span>
                        @endif
                    </dd>
                </div>
            </dl>

            <p class="mt-4 border-t border-stone-100 pt-3 text-sm text-muted">
                Estimasi biaya per unit:
                @if ($batch->estimated_unit_cost !== null)
                    <span class="font-semibold text-ink"><x-money :value="$batch->estimated_unit_cost" /></span>
                    / {{ $batch->outputStockItem?->base_unit }}
                @else
                    <span class="font-semibold text-ink">belum dapat dihitung</span>
                @endif
            </p>

            @if ($batch->cost_status === \App\Enums\CostStatus::Estimated)
                <p class="mt-2 text-xs text-muted">
                    Ini estimasi biaya bahan. Kemasan, gas, listrik, atau tenaga kerja belum termasuk.
                </p>
            @elseif ($batch->cost_status === \App\Enums\CostStatus::Unknown)
                <p class="mt-2 text-xs text-muted">
                    Sebagian atau seluruh bahan belum memiliki biaya rata-rata. Biaya produksi tidak ditampilkan seolah-olah nol.
                </p>
            @endif

            @if ($batch->notes)
                <p class="mt-4 border-t border-stone-100 pt-3 text-sm leading-6 text-muted">{{ $batch->notes }}</p>
            @endif
        </x-card>

        @if ($isReversed)
            <x-alert variant="error">
                Dibalik {{ $batch->reversed_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                oleh {{ $batch->reversedBy?->name ?? 'pengguna tidak ditemukan' }}.
                @if ($batch->reversal_reason)
                    Alasan: {{ $batch->reversal_reason }}
                @endif
            </x-alert>
        @endif

        <x-card>
            <h2 class="text-base font-semibold">Bahan yang dipakai</h2>

            <div class="mt-3 space-y-3">
                @foreach ($batch->consumptions as $consumption)
                    <div class="rounded-2xl border border-stone-100 px-4 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $consumption->ingredient?->name ?? 'Bahan tidak ditemukan' }}</p>
                                <p class="mt-0.5 text-sm text-muted">
                                    <x-quantity :value="$consumption->input_quantity" :unit="$consumption->input_unit_code" />
                                    → <x-quantity :value="$consumption->base_quantity" :unit="$consumption->ingredient?->base_unit" />
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    @if ($consumption->unit_cost_snapshot !== null)
                                        Biaya rata-rata <x-money :value="$consumption->unit_cost_snapshot" /> / {{ $consumption->ingredient?->base_unit }}
                                    @else
                                        Biaya bahan belum diketahui
                                    @endif
                                </p>
                            </div>

                            <div class="shrink-0 text-right">
                                @if ($consumption->line_cost !== null)
                                    <p class="font-semibold"><x-money :value="$consumption->line_cost" /></p>
                                @else
                                    <p class="text-sm font-semibold text-muted">—</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>

        @if ($isPosted)
            <x-card>
                <details>
                    <summary class="cursor-pointer text-sm font-semibold text-red-700">Balik produksi</summary>

                    <p class="mt-2 text-sm leading-6 text-muted">
                        Pembalik akan mengembalikan stok bahan dan mengurangi stok produk jadi. Ditolak jika stok hasil produksi sudah tidak mencukupi.
                    </p>

                    <form method="POST" action="{{ route('production.reverse', $batch) }}" class="mt-3 space-y-3" onsubmit="return confirm('Balik produksi ini?')">
                        @csrf
                        <div>
                            <label for="reversal_reason" class="mb-1.5 block text-sm font-medium text-ink">Alasan pembalik</label>
                            <textarea id="reversal_reason" name="reason" rows="2" required maxlength="2000" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Wajib diisi">{{ old('reason') }}</textarea>
                            @error('reason') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                            @error('production') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>

                        <x-secondary-button type="submit">Balik produksi</x-secondary-button>
                    </form>
                </details>
            </x-card>
        @endif
    </div>
@endsection
