@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $hour = now($businessTimezone)->hour;
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
    @endphp

    <div class="space-y-5">
        <section>
            <p class="text-sm font-medium text-muted">{{ $greeting }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">Halo, {{ $user->name }}</h1>
            <p class="mt-1 text-sm leading-6 text-muted">
                @if ($user->isAdmin())
                    Data master, inventaris, pembelian, produksi, dan kasir sudah aktif. Kelola operasional warung dari sini.
                @else
                    Kasir, riwayat transaksi, dan ketersediaan stok sudah aktif. Mulai transaksi dari menu Kasir.
                @endif
            </p>
        </section>

        @if ($stats)
            <section class="grid grid-cols-3 gap-3" aria-label="Ringkasan pengguna">
                <x-card class="!p-4">
                    <p class="text-xs font-medium text-muted">Total pengguna</p>
                    <p class="mt-2 text-2xl font-bold">{{ $stats['total_users'] }}</p>
                </x-card>
                <x-card class="!p-4">
                    <p class="text-xs font-medium text-muted">Aktif</p>
                    <p class="mt-2 text-2xl font-bold">{{ $stats['active_users'] }}</p>
                </x-card>
                <x-card class="!p-4">
                    <p class="text-xs font-medium text-muted">Admin aktif</p>
                    <p class="mt-2 text-2xl font-bold">{{ $stats['active_admins'] }}</p>
                </x-card>
            </section>

            <section class="grid grid-cols-3 gap-3" aria-label="Ringkasan data master">
                <x-card class="!p-4">
                    <p class="text-xs font-medium text-muted">Produk</p>
                    <p class="mt-2 text-2xl font-bold">{{ $stats['total_products'] }}</p>
                    <p class="mt-1 text-xs text-muted">{{ $stats['active_products'] }} siap dijual</p>
                </x-card>
                <x-card class="!p-4">
                    <p class="text-xs font-medium text-muted">Kategori</p>
                    <p class="mt-2 text-2xl font-bold">{{ $stats['total_categories'] }}</p>
                </x-card>
                <x-card class="!p-4">
                    <p class="text-xs font-medium text-muted">Pemasok</p>
                    <p class="mt-2 text-2xl font-bold">{{ $stats['total_suppliers'] }}</p>
                </x-card>
            </section>

            <x-card>
                <h2 class="text-base font-semibold">Mulai dari sini</h2>
                <p class="mt-1 text-sm text-muted">Kasir dan operasional warung yang sudah dapat digunakan.</p>

                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    <a href="{{ route('cashier.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl bg-blush/50 px-4 py-3 text-sm font-semibold text-ink transition hover:brightness-95">
                        Buka kasir
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('products.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl bg-sage px-4 py-3 text-sm font-semibold text-ink transition hover:brightness-95">
                        Kelola produk
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('categories.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl bg-lavender px-4 py-3 text-sm font-semibold text-ink transition hover:brightness-95">
                        Kategori produk
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('suppliers.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl bg-blush/40 px-4 py-3 text-sm font-semibold text-ink transition hover:brightness-95">
                        Pemasok
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('inventory.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold text-ink transition hover:bg-sage">
                        Stok bahan
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('users.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold text-ink transition hover:bg-sage">
                        Kelola pengguna
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
            </x-card>
        @else
            <x-card>
                <div class="flex items-start gap-3">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-blush/50 text-sm font-bold">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>
                    <div>
                        <h2 class="text-base font-semibold">Akun kasir</h2>
                        <p class="mt-1 text-sm leading-6 text-muted">
                            Akun Anda aktif. Pastikan nama dan akses sudah sesuai sebelum operasional dimulai.
                        </p>
                        <div class="mt-3 flex flex-wrap gap-3">
                            <a href="{{ route('cashier.index') }}" class="inline-flex text-sm font-semibold text-ink underline decoration-blush decoration-2 underline-offset-4">
                                Buka kasir
                            </a>
                            <a href="{{ route('inventory.index') }}" class="inline-flex text-sm font-semibold text-ink underline decoration-sage decoration-2 underline-offset-4">
                                Lihat stok
                            </a>
                            <a href="{{ route('profile.edit') }}" class="inline-flex text-sm font-semibold text-ink underline decoration-blush decoration-2 underline-offset-4">
                                Perbarui password
                            </a>
                        </div>
                    </div>
                </div>
            </x-card>
        @endif
    </div>
@endsection
