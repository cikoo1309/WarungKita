@extends('layouts.app')

@section('title', 'Laporan Pembelian')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Laporan pembelian</h1>
            <p class="mt-1 text-sm text-muted">{{ $from }} sampai {{ $to }}.</p>
        </div>

        @include('reports.partials.period', ['action' => 'reports.purchases'])

        <div class="grid grid-cols-2 gap-3">
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Pembelian posted</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$report['posted_total']" /></p>
                <p class="mt-1 text-xs text-muted">{{ $report['posted_count'] }} pembelian</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Utang pemasok</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$report['payable']" /></p>
                <p class="mt-1 text-xs text-muted">Sisa seluruh pembelian posted</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Draf</p>
                <p class="mt-2 text-xl font-bold">{{ $report['draft_count'] }}</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Dibatalkan</p>
                <p class="mt-2 text-xl font-bold">{{ $report['cancelled_count'] }}</p>
            </x-card>
        </div>

        <x-card>
            <h2 class="text-base font-semibold">Per pemasok</h2>

            @if ($report['by_supplier'] === [])
                <p class="mt-3 text-sm text-muted">Belum ada pembelian posted.</p>
            @else
                <ul class="mt-3 divide-y divide-stone-100 text-sm">
                    @foreach ($report['by_supplier'] as $row)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span class="min-w-0 truncate">{{ $row['name'] }} <span class="text-xs text-muted">({{ $row['count'] }})</span></span>
                            <span class="shrink-0 font-semibold"><x-money :value="$row['total']" /></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card>
            <h2 class="text-base font-semibold">Daftar pembelian</h2>

            @if ($report['purchases']->isEmpty())
                <p class="mt-3 text-sm text-muted">Tidak ada pembelian pada periode ini.</p>
            @else
                <ul class="mt-3 divide-y divide-stone-100 text-sm">
                    @foreach ($report['purchases'] as $purchase)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('purchases.show', $purchase) }}" class="font-semibold hover:underline">{{ $purchase->invoice_number }}</a>
                                    <p class="text-xs text-muted">{{ $purchase->supplier?->name ?? 'Tanpa pemasok' }} · {{ $purchase->purchased_at?->timezone(config('dapurkita.business_timezone'))->format('d/m/Y H:i') }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="font-semibold"><x-money :value="$purchase->total_amount" /></p>
                                    <x-badge :variant="$purchase->status->value === 'posted' ? 'success' : ($purchase->status->value === 'cancelled' ? 'danger' : 'neutral')">{{ $purchase->status->label() }}</x-badge>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
@endsection
