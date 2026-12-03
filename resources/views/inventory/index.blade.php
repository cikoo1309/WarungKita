@extends('layouts.app')

@section('title', 'Stok')

@section('content')
    @php
        $canManage = auth()->user()->isAdmin();
    @endphp

    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Stok</h1>
                <p class="mt-1 text-sm text-muted">Pantau ketersediaan bahan dan produk jadi.</p>
            </div>

            @if ($canManage)
                <a href="{{ route('ingredients.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-stone-800">
                    Tambah bahan
                </a>
            @endif
        </div>

        <section class="grid grid-cols-3 gap-3" aria-label="Ringkasan stok">
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Item aktif</p>
                <p class="mt-2 text-2xl font-bold">{{ $stats['total'] }}</p>
            </x-card>
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Menipis</p>
                <p class="mt-2 text-2xl font-bold">{{ $stats['low'] }}</p>
            </x-card>
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Habis</p>
                <p class="mt-2 text-2xl font-bold">{{ $stats['out'] }}</p>
            </x-card>
        </section>

        <form method="GET" action="{{ route('inventory.index') }}" class="flex gap-2">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari bahan atau produk"
                class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            >
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
                Cari
            </button>
        </form>

        @if ($canManage)
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('inventory.reconcile') }}" class="inline-flex min-h-10 items-center rounded-xl border border-stone-200 bg-white px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                    Rekonsiliasi stok
                </a>
            </div>
        @endif

        @if ($stockItems->isEmpty())
            <x-empty-state
                title="Belum ada data stok"
                description="{{ $canManage ? 'Tambahkan bahan atau buat produk dengan pelacakan stok jadi.' : 'Belum ada bahan atau produk yang dilacak.' }}"
            >
                @if ($canManage)
                    <a href="{{ route('ingredients.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white">
                        Tambah bahan
                    </a>
                @endif
            </x-empty-state>
        @else
            <div class="space-y-3">
                @foreach ($stockItems as $stockItem)
                    @php
                        $isLow = (float) $stockItem->minimum_stock > 0
                            && (float) $stockItem->current_stock <= (float) $stockItem->minimum_stock;
                        $isEmpty = (float) $stockItem->current_stock <= 0;
                    @endphp

                    <x-card class="!p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $stockItem->name }}</p>
                                <p class="mt-0.5 truncate text-sm text-muted">
                                    {{ $stockItem->type->label() }}
                                    @if ($stockItem->product)
                                        · {{ $stockItem->product->name }}
                                    @endif
                                </p>
                            </div>

                            <div class="text-right">
                                <p class="text-lg font-bold">
                                    <x-quantity :value="$stockItem->current_stock" :unit="$stockItem->base_unit" />
                                </p>
                                <p class="mt-0.5 text-xs text-muted">
                                    Min. <x-quantity :value="$stockItem->minimum_stock" :unit="$stockItem->base_unit" />
                                </p>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @if (! $stockItem->is_active)
                                <x-badge variant="neutral">Nonaktif</x-badge>
                            @elseif ($isEmpty)
                                <x-badge variant="danger">Habis</x-badge>
                            @elseif ($isLow)
                                <x-badge variant="warning">Menipis</x-badge>
                            @else
                                <x-badge variant="success">Tersedia</x-badge>
                            @endif
                            <x-badge variant="info">{{ $stockItem->type->label() }}</x-badge>
                        </div>

                        <div class="mt-4 border-t border-stone-100 pt-3">
                            <a href="{{ route('inventory.show', $stockItem) }}" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                                Lihat stok
                            </a>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $stockItems->links() }}
            </div>
        @endif
    </div>
@endsection
