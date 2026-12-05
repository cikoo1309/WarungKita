@extends('layouts.app')

@section('title', 'Laporan Inventaris')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Laporan inventaris</h1>
            <p class="mt-1 text-sm text-muted">Saldo, nilai persediaan, dan pergerakan terbaru.</p>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Item</p>
                <p class="mt-2 text-xl font-bold">{{ $report['item_count'] }}</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Nilai persediaan</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$report['stock_value']" /></p>
                <p class="mt-1 text-xs text-muted">Hanya item dengan biaya</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Stok menipis</p>
                <p class="mt-2 text-xl font-bold">{{ $report['low_stock'] }}</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Stok habis</p>
                <p class="mt-2 text-xl font-bold">{{ $report['out_of_stock'] }}</p>
            </x-card>
        </div>

        <x-card>
            <h2 class="text-base font-semibold">Stok saat ini</h2>

            @if ($report['items']->isEmpty())
                <p class="mt-3 text-sm text-muted">Belum ada item stok.</p>
            @else
                <ul class="mt-3 divide-y divide-stone-100 text-sm">
                    @foreach ($report['items'] as $item)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-medium">{{ $item->name }}</p>
                                    <p class="text-xs text-muted">{{ $item->type->label() }}{{ $item->product ? ' · '.$item->product->name : '' }}</p>
                                </div>
                                <p class="shrink-0 text-right font-semibold"><x-quantity :value="$item->current_stock" :unit="$item->base_unit" /></p>
                            </div>

                            <dl class="mt-2 grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <dt class="text-muted">Minimum</dt>
                                    <dd class="font-medium"><x-quantity :value="$item->minimum_stock" :unit="$item->base_unit" /></dd>
                                </div>
                                <div class="text-right">
                                    <dt class="text-muted">Nilai persediaan</dt>
                                    <dd class="font-medium">
                                        @if ($item->average_unit_cost === null)
                                            Tidak diketahui
                                        @else
                                            <x-money :value="bcmul((string) $item->current_stock, (string) $item->average_unit_cost, 2)" />
                                        @endif
                                    </dd>
                                </div>
                            </dl>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card>
            <h2 class="text-base font-semibold">Pergerakan terbaru</h2>

            @if ($report['movements']->isEmpty())
                <p class="mt-3 text-sm text-muted">Belum ada pergerakan stok.</p>
            @else
                <ul class="mt-3 divide-y divide-stone-100 text-sm">
                    @foreach ($report['movements'] as $movement)
                        <li class="flex items-start justify-between gap-3 py-2">
                            <span class="min-w-0">
                                <span class="block font-medium">{{ $movement->stockItem?->name }}</span>
                                <span class="block text-xs text-muted">{{ $movement->movement_type->label() }} · {{ $movement->created_at?->timezone(config('dapurkita.business_timezone'))->format('d/m/Y H:i') }} · {{ $movement->user?->name }}</span>
                            </span>
                            <span class="shrink-0 font-semibold {{ bccomp((string) $movement->quantity_delta, '0', 4) < 0 ? 'text-red-700' : 'text-emerald-700' }}">
                                <x-quantity :value="$movement->quantity_delta" :unit="$movement->stockItem?->base_unit" />
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
@endsection
