@extends('layouts.app')

@section('title', 'Tambah Kategori')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Tambah kategori</h1>
            <p class="mt-1 text-sm text-muted">Kategori aktif dapat dipakai untuk produk baru.</p>
        </div>

        <x-card>
            @include('categories._form', ['category' => null])
        </x-card>
    </div>
@endsection
