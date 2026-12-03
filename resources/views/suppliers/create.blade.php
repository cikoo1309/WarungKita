@extends('layouts.app')

@section('title', 'Tambah Pemasok')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Tambah pemasok</h1>
            <p class="mt-1 text-sm text-muted">Catat kontak pemasok bahan atau barang.</p>
        </div>

        <x-card>
            @include('suppliers._form', ['supplier' => null])
        </x-card>
    </div>
@endsection
