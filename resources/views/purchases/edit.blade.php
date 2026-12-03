@extends('layouts.app')

@section('title', 'Edit Pembelian')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('purchases.show', $purchase) }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                ← Kembali ke pembelian
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight">Edit draf pembelian</h1>
            <p class="mt-1 text-sm text-muted">{{ $purchase->invoice_number }} · Item dan total akan dihitung ulang saat disimpan.</p>
        </div>

        <x-card>
            @include('purchases._form', [
                'purchase' => $purchase,
                'suppliers' => $suppliers,
                'stockItems' => $stockItems,
                'defaultPurchasedAt' => null,
            ])
        </x-card>
    </div>
@endsection
