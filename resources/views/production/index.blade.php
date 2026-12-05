@extends('layouts.app')

@section('title', 'Produksi')

@section('content')
    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Produksi</h1>
                <p class="mt-1 text-sm text-muted">Catat pemakaian bahan dan hasil produk jadi.</p>
            </div>

            <a href="{{ route('production.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-stone-800">
                Tambah
            </a>
        </div>

        <section class="grid grid-cols-3 gap-3" aria-label="Ringkasan produksi">
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Diposting</p>
                <p class="mt-2 text-2xl font-bold">{{ $stats['posted'] }}</p>
            </x-card>
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Dibalik</p>
                <p class="mt-2 text-2xl font-bold">{{ $stats['reversed'] }}</p>
            </x-card>
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Bulan ini</p>
                <p class="mt-2 text-2xl font-bold">{{ $stats['month'] }}</p>
            </x-card>
        </section>

        <form method="GET" action="{{ route('production.index') }}" class="flex gap-2">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama produk"
                class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            >
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
                Cari
            </button>
        </form>

        @if ($batches->isEmpty())
            <x-empty-state
                title="Belum ada produksi"
                description="Catat produksi untuk mengurangi stok bahan dan menambah stok produk jadi."
            >
                <a href="{{ route('production.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white">
                    Tambah produksi
                </a>
            </x-empty-state>
        @else
            <div class="space-y-3">
                @foreach ($batches as $batch)
                    <x-card class="!p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $batch->product?->name ?? 'Produk tidak ditemukan' }}</p>
                                <p class="mt-0.5 truncate text-sm text-muted">
                                    <x-quantity :value="$batch->quantity_produced" :unit="$batch->outputStockItem?->base_unit" />
                                    · {{ $batch->produced_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                                </p>
                            </div>

                            <x-badge :variant="$batch->status === \App\Enums\ProductionStatus::Posted ? 'success' : 'danger'">
                                {{ $batch->status->label() }}
                            </x-badge>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-stone-100 pt-3 text-sm">
                            <div>
                                <dt class="text-xs text-muted">Biaya bahan</dt>
                                <dd class="mt-1 font-semibold">
                                    @if ($batch->total_material_cost !== null)
                                        <x-money :value="$batch->total_material_cost" />
                                    @else
                                        <span class="text-muted">Belum diketahui</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="text-right">
                                <dt class="text-xs text-muted">Status biaya</dt>
                                <dd class="mt-1">
                                    <x-badge :variant="$batch->cost_status === \App\Enums\CostStatus::Estimated ? 'warning' : 'neutral'">
                                        {{ $batch->cost_status->label() }}
                                    </x-badge>
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-4 border-t border-stone-100 pt-3">
                            <a href="{{ route('production.show', $batch) }}" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                                Lihat
                            </a>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $batches->links() }}
            </div>
        @endif
    </div>
@endsection
