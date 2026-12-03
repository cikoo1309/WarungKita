@extends('layouts.app')

@section('title', 'Profil')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Profil</h1>
            <p class="mt-1 text-sm text-muted">Informasi akun dan keamanan.</p>
        </div>

        <x-card>
            <dl class="space-y-3 text-sm">
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-muted">Nama</dt>
                    <dd class="text-right font-semibold">{{ $user->name }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-muted">Email</dt>
                    <dd class="min-w-0 truncate text-right font-semibold">{{ $user->email }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-muted">Role</dt>
                    <dd><x-badge :variant="$user->isAdmin() ? 'info' : 'neutral'">{{ $user->role->label() }}</x-badge></dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-muted">Status</dt>
                    <dd><x-badge variant="success">Aktif</x-badge></dd>
                </div>
            </dl>
        </x-card>

        <x-card>
            <h2 class="text-base font-semibold">Ubah password</h2>
            <p class="mt-1 text-sm text-muted">Masukkan password saat ini untuk mengonfirmasi perubahan.</p>

            <form method="POST" action="{{ route('profile.password.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <x-input name="current_password" label="Password saat ini" type="password" required autocomplete="current-password" />

                <x-input name="password" label="Password baru" type="password" required autocomplete="new-password" />

                <x-input name="password_confirmation" label="Konfirmasi password baru" type="password" required autocomplete="new-password" />

                <x-primary-button>Simpan password</x-primary-button>
            </form>
        </x-card>
    </div>
@endsection
