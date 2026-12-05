@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Laporan keuangan</h1>
                <p class="mt-1 text-sm text-muted">{{ $from }} sampai {{ $to }}.</p>
            </div>
            <a href="{{ route('reports.finance.export', ['from' => $from, 'to' => $to]) }}" class="inline-flex min-h-10 items-center rounded-2xl border border-stone-200 bg-white px-4 text-sm font-semibold text-ink transition hover:bg-sage">
                Export CSV
            </a>
        </div>

        @include('reports.partials.period', ['action' => 'reports.finance'])

        @if ($report['unknown_revenue'] !== '0.00')
            <x-alert variant="warning">
                Sebagian penjualan belum memiliki HPP yang lengkap. Laba kotor dan estimasi laba hanya dihitung dari HPP yang diketahui, bukan dianggap nol.
            </x-alert>
        @endif

        <div class="grid grid-cols-2 gap-3">
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Omzet</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$report['revenue']" /></p>
                <p class="mt-1 text-xs text-muted">{{ $report['sale_count'] }} transaksi valid</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">HPP diketahui</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$report['known_cogs']" /></p>
                <p class="mt-1 text-xs text-muted">Cakupan {{ number_format((float) $report['cogs_coverage_percent'], 1, ',', '.') }}% omzet</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Laba kotor</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$report['gross_profit']" /></p>
                <p class="mt-1 text-xs text-muted">Hanya HPP diketahui</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Pengeluaran</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$report['expenses']" /></p>
                <p class="mt-1 text-xs text-muted">{{ $report['expense_count'] }} pengeluaran</p>
            </x-card>
        </div>

        <x-card>
            <h2 class="text-base font-semibold">Estimasi laba operasional</h2>
            <p class="mt-2 text-2xl font-bold"><x-money :value="$report['estimated_profit']" /></p>
            <p class="mt-1 text-sm text-muted">Laba kotor berdasarkan HPP diketahui dikurangi pengeluaran operasional tercatat.</p>

            <dl class="mt-4 space-y-2 border-t border-stone-100 pt-4 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Omzet dengan HPP diketahui</dt>
                    <dd class="font-semibold"><x-money :value="$report['known_revenue']" /></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Omzet tanpa HPP lengkap</dt>
                    <dd class="font-semibold"><x-money :value="$report['unknown_revenue']" /></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Item HPP diketahui</dt>
                    <dd class="font-semibold">{{ $report['known_items'] }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Item HPP belum lengkap</dt>
                    <dd class="font-semibold">{{ $report['unknown_items'] }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card>
            <h2 class="text-base font-semibold">Arus kas aktual (tunai)</h2>

            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Kas masuk penjualan</dt>
                    <dd class="font-semibold"><x-money :value="$report['cash_in_sales']" /></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Pembalik pembayaran pemasok</dt>
                    <dd class="font-semibold"><x-money :value="$report['cash_in_supplier_reversals']" /></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Pembayaran pemasok tunai</dt>
                    <dd class="font-semibold"><x-money :value="$report['cash_out_supplier_payments']" /></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Pengeluaran tunai</dt>
                    <dd class="font-semibold"><x-money :value="$report['cash_out_expenses']" /></dd>
                </div>
                <div class="flex justify-between gap-3 border-t border-stone-100 pt-2">
                    <dt class="font-semibold">Arus kas bersih</dt>
                    <dd class="font-semibold"><x-money :value="$report['cash_net']" /></dd>
                </div>
            </dl>

            <p class="mt-3 text-xs text-muted">Transfer bank dan QRIS tidak dihitung sebagai uang fisik.</p>
        </x-card>

        <x-card>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold">Utang pemasok</h2>
                <p class="text-lg font-bold"><x-money :value="$report['supplier_payable']" /></p>
            </div>
            <p class="mt-1 text-sm text-muted">Sisa kewajiban dari pembelian posted setelah pembayaran valid.</p>
        </x-card>
    </div>
@endsection
