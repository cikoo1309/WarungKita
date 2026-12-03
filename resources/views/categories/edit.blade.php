@extends('layouts.app')

@section('title', 'Edit Kategori')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Edit kategori</h1>
            <p class="mt-1 text-sm text-muted">Perbarui nama atau urutan tampil kategori.</p>
        </div>

        <x-card>
            @include('categories._form', ['category' => $category])
        </x-card>
    </div>
@endsection
