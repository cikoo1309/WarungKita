@extends('layouts.app')

@section('title', 'Edit Pemasok')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Edit pemasok</h1>
            <p class="mt-1 text-sm text-muted">Perbarui kontak atau catatan pemasok.</p>
        </div>

        <x-card>
            @include('suppliers._form', ['supplier' => $supplier])
        </x-card>
    </div>
@endsection
