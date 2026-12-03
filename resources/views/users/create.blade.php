@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Tambah pengguna</h1>
            <p class="mt-1 text-sm text-muted">Buat akun baru untuk admin atau kasir.</p>
        </div>

        <x-card>
            @include('users._form', ['user' => null])
        </x-card>
    </div>
@endsection
