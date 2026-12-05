@extends('layouts.app')

@section('title', 'Tambah Produksi')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('production.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                ← Kembali ke produksi
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight">Tambah produksi</h1>
            <p class="mt-1 text-sm text-muted">Masukkan bahan yang benar-benar dipakai dan jumlah produk jadi yang dihasilkan.</p>
        </div>

        @include('production._form', [
            'batch' => null,
            'formAction' => route('production.store'),
            'defaultProducedAt' => $defaultProducedAt,
        ])
    </div>
@endsection
