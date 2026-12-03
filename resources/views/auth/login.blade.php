@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <x-card class="mt-6">
        <h2 class="text-xl font-bold tracking-tight">Masuk</h2>
        <p class="mt-1 text-sm text-muted">Gunakan akun yang diberikan oleh admin.</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
            @csrf

            <x-input
                name="email"
                label="Email"
                type="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
            />

            <x-input
                name="password"
                label="Password"
                type="password"
                required
                autocomplete="current-password"
            />

            <label class="flex items-center gap-3 text-sm text-muted">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-stone-300 text-ink focus:ring-ink">
                Ingat saya di perangkat ini
            </label>

            <x-primary-button class="w-full">Masuk</x-primary-button>
        </form>
    </x-card>

    <p class="mt-5 text-center text-sm text-muted">
        Belum punya akses? Hubungi admin warung.
    </p>
@endsection
