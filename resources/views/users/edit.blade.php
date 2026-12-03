@extends('layouts.app')

@section('title', 'Edit Pengguna')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Edit pengguna</h1>
            <p class="mt-1 text-sm text-muted">Perbarui identitas dan role akun.</p>
        </div>

        <x-card>
            @include('users._form', ['user' => $user])
        </x-card>
    </div>
@endsection
