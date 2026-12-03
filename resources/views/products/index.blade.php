@extends('layouts.app')

@section('title', 'Produk')

@section('content')
    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Produk</h1>
                <p class="mt-1 text-sm text-muted">Daftar menu dan barang yang dijual warung.</p>
            </div>
            <a href="{{ route('products.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-stone-800">
                Tambah
            </a>
        </div>

        @if ($products->isEmpty())
            <x-empty-state
                title="Belum ada produk"
                description="Tambahkan produk pertama setelah membuat kategori."
            >
                <a href="{{ route('products.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white">
                    Tambah produk
                </a>
            </x-empty-state>
        @else
            <div class="space-y-3">
                @foreach ($products as $product)
                    <x-card class="!p-4">
                        <div class="flex items-start gap-3">
                            @if ($product->image_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path) }}"
                                    alt=""
                                    class="size-16 shrink-0 rounded-2xl object-cover"
                                >
                            @else
                                <div class="flex size-16 shrink-0 items-center justify-center rounded-2xl bg-sage text-lg font-bold">
                                    {{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold">{{ $product->name }}</p>
                                <p class="mt-0.5 truncate text-sm text-muted">
                                    {{ $product->category->name }}
                                    @if ($product->sku)
                                        · {{ $product->sku }}
                                    @endif
                                </p>
                                <p class="mt-1 font-semibold">Rp {{ number_format((float) $product->selling_price, 0, ',', '.') }}</p>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <x-badge variant="info">{{ $product->stock_tracking_mode->label() }}</x-badge>
                                    <x-badge :variant="$product->is_active ? 'success' : 'neutral'">
                                        {{ $product->is_active ? 'Aktif' : 'Diarsipkan' }}
                                    </x-badge>
                                    <x-badge :variant="$product->is_available ? 'success' : 'warning'">
                                        {{ $product->is_available ? 'Dijual' : 'Tidak dijual' }}
                                    </x-badge>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3">
                            <a href="{{ route('products.edit', $product) }}" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                                Edit
                            </a>

                            <form method="POST" action="{{ route('products.status', $product) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold transition {{ $product->is_active ? 'text-red-700 hover:bg-red-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                    {{ $product->is_active ? 'Arsipkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $products->links() }}
            </div>
        @endif
    </div>
@endsection
