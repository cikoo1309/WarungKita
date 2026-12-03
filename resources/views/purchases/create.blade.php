@extends('layouts.app')

@section('title', 'Pembelian Baru')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('purchases.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                ← Kembali ke pembelian
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight">Pembelian baru</h1>
            <p class="mt-1 text-sm text-muted">Simpan sebagai draf dahulu. Stok baru berubah setelah pembelian diposting.</p>
        </div>

        <x-card>
            @include('purchases._form', [
                'purchase' => null,
                'suppliers' => $suppliers,
                'stockItems' => $stockItems,
                'defaultPurchasedAt' => $defaultPurchasedAt,
            ])
        </x-card>
    </div>
@endsection
