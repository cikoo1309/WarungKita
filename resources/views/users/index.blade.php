@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Pengguna</h1>
                <p class="mt-1 text-sm text-muted">Kelola akses admin dan kasir.</p>
            </div>
            <a href="{{ route('users.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-stone-800">
                Tambah
            </a>
        </div>

        @if ($users->isEmpty())
            <x-empty-state
                title="Belum ada pengguna"
                description="Tambahkan akun admin atau kasir untuk mulai menggunakan DapurKita."
            >
                <a href="{{ route('users.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white">
                    Tambah pengguna
                </a>
            </x-empty-state>
        @else
            <div class="space-y-3">
                @foreach ($users as $user)
                    <x-card class="!p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $user->name }}</p>
                                <p class="mt-0.5 truncate text-sm text-muted">{{ $user->email }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <x-badge :variant="$user->isAdmin() ? 'info' : 'neutral'">{{ $user->role->label() }}</x-badge>
                                    <x-badge :variant="$user->is_active ? 'success' : 'danger'">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                    @if ($user->is(auth()->user()))
                                        <x-badge variant="warning">Akun Anda</x-badge>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3">
                            <a href="{{ route('users.edit', $user) }}" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                                Edit
                            </a>

                            @unless ($user->is(auth()->user()))
                                <form method="POST" action="{{ route('users.status', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold transition {{ $user->is_active ? 'text-red-700 hover:bg-red-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                        {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endunless
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
