@extends('layouts.app')

@section('title', 'Edit Produk')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Edit produk</h1>
            <p class="mt-1 text-sm text-muted">Perbarui data produk tanpa menghapus riwayatnya.</p>
        </div>

        <x-card>
            @include('products._form', ['product' => $product])
        </x-card>
    </div>
@endsection
