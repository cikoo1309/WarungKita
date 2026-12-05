@extends('layouts.app')

@section('title', 'Lainnya')

@section('content')
    @php
        $user = auth()->user();
    @endphp

    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Lainnya</h1>
            <p class="mt-1 text-sm text-muted">Akses akun dan pengaturan pendukung.</p>
        </div>

        <x-card>
            <div class="flex items-center gap-3">
                <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-sage text-lg font-bold">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="truncate font-semibold">{{ $user->name }}</p>
                    <p class="truncate text-sm text-muted">{{ $user->email }}</p>
                </div>
            </div>
        </x-card>

        <section class="space-y-2">
            <h2 class="px-1 text-xs font-semibold uppercase tracking-wide text-muted">Operasional</h2>
            <div class="grid gap-2">
                <a href="{{ route('cashier.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                    Kasir
                    <span aria-hidden="true">→</span>
                </a>
                <a href="{{ route('cashier.history') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                    Riwayat penjualan
                    <span aria-hidden="true">→</span>
                </a>
                <a href="{{ route('inventory.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                    Stok
                    <span aria-hidden="true">→</span>
                </a>

                @if ($user->isAdmin())
                    <a href="{{ route('purchases.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Pembelian
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('production.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Produksi
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('expenses.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Pengeluaran
                        <span aria-hidden="true">→</span>
                    </a>
                    @if (config('dapurkita.features.cash_sessions'))
                        <a href="{{ route('cash-sessions.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                            Sesi kas
                            <span aria-hidden="true">→</span>
                        </a>
                    @endif
                @endif
            </div>
        </section>

        @if ($user->isAdmin())
            <section class="space-y-2">
                <h2 class="px-1 text-xs font-semibold uppercase tracking-wide text-muted">Laporan</h2>
                <div class="grid gap-2">
                    <a href="{{ route('reports.sales') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Penjualan
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('reports.finance') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Keuangan
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('reports.inventory') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Inventaris
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('reports.purchases') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Pembelian
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
            </section>
        @endif

        @if ($user->isAdmin())
            <section class="space-y-2">
                <h2 class="px-1 text-xs font-semibold uppercase tracking-wide text-muted">Data master</h2>
                <div class="grid gap-2">
                    <a href="{{ route('products.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Produk
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('categories.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Kategori
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('suppliers.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Pemasok
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
            </section>
        @endif

        <section class="space-y-2">
            <h2 class="px-1 text-xs font-semibold uppercase tracking-wide text-muted">Akun dan warung</h2>
            <div class="grid gap-2">
                <a href="{{ route('profile.edit') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                    Profil dan password
                    <span aria-hidden="true">→</span>
                </a>

                @if ($user->isAdmin())
                    <a href="{{ route('users.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Kelola pengguna
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('settings.edit') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Pengaturan warung
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('activity-logs.index') }}" class="flex min-h-12 items-center justify-between rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm font-semibold transition hover:bg-sage">
                        Riwayat aktivitas
                        <span aria-hidden="true">→</span>
                    </a>
                @endif
            </div>
        </section>

        <p class="text-center text-xs text-muted">
            {{ $businessName }} · {{ $businessTimezone }} · {{ $currency }}
        </p>
    </div>
@endsection
