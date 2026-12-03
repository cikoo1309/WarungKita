@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Kategori</h1>
                <p class="mt-1 text-sm text-muted">Kelompokkan produk agar mudah dicari saat berjualan.</p>
            </div>
            <a href="{{ route('categories.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-stone-800">
                Tambah
            </a>
        </div>

        @if ($categories->isEmpty())
            <x-empty-state
                title="Belum ada kategori"
                description="Buat kategori pertama, misalnya Makanan, Minuman, atau Camilan."
            >
                <a href="{{ route('categories.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white">
                    Tambah kategori
                </a>
            </x-empty-state>
        @else
            <div class="space-y-3">
                @foreach ($categories as $category)
                    <x-card class="!p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $category->name }}</p>
                                <p class="mt-0.5 text-sm text-muted">
                                    {{ $category->products_count }} produk · Urutan {{ $category->sort_order }}
                                </p>
                                <div class="mt-3">
                                    <x-badge :variant="$category->is_active ? 'success' : 'neutral'">
                                        {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3">
                            <a href="{{ route('categories.edit', $category) }}" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                                Edit
                            </a>

                            <form method="POST" action="{{ route('categories.status', $category) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold transition {{ $category->is_active ? 'text-red-700 hover:bg-red-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                    {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
@endsection
