@extends('layouts.app')

@section('title', 'Pemasok')

@section('content')
    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Pemasok</h1>
                <p class="mt-1 text-sm text-muted">Simpan kontak pemasok bahan dan barang warung.</p>
            </div>
            <a href="{{ route('suppliers.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-stone-800">
                Tambah
            </a>
        </div>

        @if ($suppliers->isEmpty())
            <x-empty-state
                title="Belum ada pemasok"
                description="Tambahkan pemasok untuk memudahkan pencatatan pembelian nanti."
            >
                <a href="{{ route('suppliers.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white">
                    Tambah pemasok
                </a>
            </x-empty-state>
        @else
            <div class="space-y-3">
                @foreach ($suppliers as $supplier)
                    <x-card class="!p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $supplier->name }}</p>
                                @if ($supplier->phone)
                                    <p class="mt-0.5 truncate text-sm text-muted">{{ $supplier->phone }}</p>
                                @endif
                                @if ($supplier->address)
                                    <p class="mt-1 line-clamp-2 text-sm leading-6 text-muted">{{ $supplier->address }}</p>
                                @endif
                                <div class="mt-3">
                                    <x-badge :variant="$supplier->is_active ? 'success' : 'neutral'">
                                        {{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3">
                            <a href="{{ route('suppliers.edit', $supplier) }}" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                                Edit
                            </a>

                            <form method="POST" action="{{ route('suppliers.status', $supplier) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold transition {{ $supplier->is_active ? 'text-red-700 hover:bg-red-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                    {{ $supplier->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>
@endsection
