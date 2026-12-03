@extends('layouts.app')

@section('title', 'Tambah Produk')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Tambah produk</h1>
            <p class="mt-1 text-sm text-muted">Isi data menu yang akan dijual.</p>
        </div>

        @if ($categories->isEmpty())
            <x-empty-state
                title="Kategori belum tersedia"
                description="Buat kategori aktif terlebih dahulu sebelum menambahkan produk."
            >
                <a href="{{ route('categories.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white">
                    Tambah kategori
                </a>
            </x-empty-state>
        @else
            <x-card>
                @include('products._form', ['product' => null])
            </x-card>
        @endif
    </div>
@endsection
