@extends('layouts.app')

@section('title', 'Kategori Pengeluaran')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Kategori pengeluaran</h1>
                <p class="mt-1 text-sm text-muted">Kelompokkan biaya operasional agar laporan mudah ditelusuri.</p>
            </div>
            <a href="{{ route('expenses.index') }}" class="inline-flex min-h-10 items-center rounded-2xl border border-stone-200 bg-white px-4 text-sm font-semibold text-ink transition hover:bg-sage">
                Pengeluaran
            </a>
        </div>

        <x-card>
            <h2 class="text-base font-semibold">Tambah kategori</h2>

            <form method="POST" action="{{ route('expense-categories.store') }}" class="mt-4 flex flex-wrap items-end gap-2">
                @csrf
                <div class="min-w-48 flex-1">
                    <x-input name="name" label="Nama kategori" :value="old('name')" required />
                </div>
                <x-primary-button>Tambah</x-primary-button>
            </form>
        </x-card>

        <x-card>
            <h2 class="text-base font-semibold">Daftar kategori</h2>

            @if ($categories->isEmpty())
                <p class="mt-3 text-sm text-muted">Belum ada kategori.</p>
            @else
                <ul class="mt-3 divide-y divide-stone-100 text-sm">
                    @foreach ($categories as $category)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold">{{ $category->name }}</p>
                                    <p class="text-xs text-muted">{{ $category->expenses_count }} pengeluaran</p>
                                </div>
                                <x-badge :variant="$category->is_active ? 'success' : 'neutral'">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </div>

                            <div class="mt-2 flex flex-wrap items-end gap-2">
                                <form method="POST" action="{{ route('expense-categories.update', $category) }}" class="flex flex-1 items-end gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $category->name }}" required class="min-h-9 min-w-32 flex-1 rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                    <x-secondary-button type="submit" class="min-h-9 px-3 text-xs">Simpan</x-secondary-button>
                                </form>

                                <form method="POST" action="{{ route('expense-categories.status', $category) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-secondary-button type="submit" class="min-h-9 px-3 text-xs">{{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-secondary-button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
@endsection
