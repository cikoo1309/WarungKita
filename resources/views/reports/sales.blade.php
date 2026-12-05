@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Laporan penjualan</h1>
                <p class="mt-1 text-sm text-muted">{{ $from }} sampai {{ $to }}.</p>
            </div>
            <a href="{{ route('reports.sales.export', ['from' => $from, 'to' => $to]) }}" class="inline-flex min-h-10 items-center rounded-2xl border border-stone-200 bg-white px-4 text-sm font-semibold text-ink transition hover:bg-sage">
                Export CSV
            </a>
        </div>

        @include('reports.partials.period', ['action' => 'reports.sales'])

        <div class="grid grid-cols-2 gap-3">
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Omzet valid</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$report['revenue']" /></p>
                <p class="mt-1 text-xs text-muted">{{ $report['count'] }} transaksi</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Rata-rata</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$report['average']" /></p>
                <p class="mt-1 text-xs text-muted">Per transaksi valid</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Void</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$report['void_total']" /></p>
                <p class="mt-1 text-xs text-muted">{{ $report['void_count'] }} transaksi dibatalkan</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Produk terjual</p>
                <p class="mt-2 text-xl font-bold">{{ count($report['top_products']) }}</p>
                <p class="mt-1 text-xs text-muted">Jenis produk teratas</p>
            </x-card>
        </div>

        <x-card>
            <h2 class="text-base font-semibold">Penjualan harian</h2>

            @if ($report['daily'] === [])
                <p class="mt-3 text-sm text-muted">Belum ada transaksi valid pada periode ini.</p>
            @else
                <ul class="mt-3 divide-y divide-stone-100 text-sm">
                    @foreach ($report['daily'] as $row)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span class="min-w-0">
                                <span class="block font-medium">{{ $row['date'] }}</span>
                                <span class="block text-xs text-muted">{{ $row['count'] }} transaksi</span>
                            </span>
                            <span class="shrink-0 font-semibold"><x-money :value="$row['total']" /></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card>
            <h2 class="text-base font-semibold">Produk terlaris</h2>

            @if ($report['top_products'] === [])
                <p class="mt-3 text-sm text-muted">Belum ada item terjual.</p>
            @else
                <ul class="mt-3 divide-y divide-stone-100 text-sm">
                    @foreach ($report['top_products'] as $row)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span class="min-w-0 truncate">{{ $row['name'] }}</span>
                            <span class="shrink-0 text-right">
                                <span class="font-semibold"><x-money :value="$row['total']" /></span>
                                <span class="block text-xs text-muted"><x-quantity :value="$row['quantity']" /></span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-card>
                <h2 class="text-base font-semibold">Metode pembayaran</h2>

                @if ($report['methods'] === [])
                    <p class="mt-3 text-sm text-muted">Belum ada pembayaran.</p>
                @else
                    <ul class="mt-3 divide-y divide-stone-100 text-sm">
                        @foreach ($report['methods'] as $row)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <span>{{ $row['label'] }} <span class="text-xs text-muted">({{ $row['count'] }})</span></span>
                                <span class="font-semibold"><x-money :value="$row['total']" /></span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card>
                <h2 class="text-base font-semibold">Per kasir</h2>

                @if ($report['cashiers'] === [])
                    <p class="mt-3 text-sm text-muted">Belum ada transaksi.</p>
                @else
                    <ul class="mt-3 divide-y divide-stone-100 text-sm">
                        @foreach ($report['cashiers'] as $row)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <span class="min-w-0 truncate">{{ $row['name'] }} <span class="text-xs text-muted">({{ $row['count'] }})</span></span>
                                <span class="shrink-0 font-semibold"><x-money :value="$row['total']" /></span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>
    </div>
@endsection
