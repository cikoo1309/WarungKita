@extends('layouts.app')

@section('title', 'Pembelian')

@section('content')
    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Pembelian</h1>
                <p class="mt-1 text-sm text-muted">Catat pembelian bahan dan produk dari pemasok.</p>
            </div>

            <a href="{{ route('purchases.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-stone-800">
                Tambah
            </a>
        </div>

        <section class="grid grid-cols-3 gap-3" aria-label="Ringkasan pembelian">
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Draf</p>
                <p class="mt-2 text-2xl font-bold">{{ $stats['draft'] }}</p>
            </x-card>
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Diposting</p>
                <p class="mt-2 text-2xl font-bold">{{ $stats['posted'] }}</p>
            </x-card>
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Sisa utang</p>
                <p class="mt-2 text-lg font-bold"><x-money :value="$stats['payable']" /></p>
            </x-card>
        </section>

        <form method="GET" action="{{ route('purchases.index') }}" class="flex gap-2">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nomor pembelian atau pemasok"
                class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            >
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
                Cari
            </button>
        </form>

        @if ($purchases->isEmpty())
            <x-empty-state
                title="Belum ada pembelian"
                description="Buat draf pembelian, periksa item, lalu posting untuk menambah stok."
            >
                <a href="{{ route('purchases.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white">
                    Tambah pembelian
                </a>
            </x-empty-state>
        @else
            <div class="space-y-3">
                @foreach ($purchases as $purchase)
                    @php
                        $paid = (string) ($purchase->confirmed_paid_amount ?? '0.00');
                        $remaining = bcsub((string) $purchase->total_amount, $paid, 2);
                    @endphp

                    <x-card class="!p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $purchase->invoice_number }}</p>
                                <p class="mt-0.5 truncate text-sm text-muted">
                                    {{ $purchase->supplier?->name ?? 'Tanpa pemasok' }}
                                    · {{ $purchase->purchased_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                                </p>
                            </div>

                            <x-badge :variant="match ($purchase->status) {
                                \App\Enums\PurchaseStatus::Draft => 'warning',
                                \App\Enums\PurchaseStatus::Posted => 'success',
                                default => 'neutral',
                            }">
                                {{ $purchase->status->label() }}
                            </x-badge>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-stone-100 pt-3 text-sm">
                            <div>
                                <dt class="text-xs text-muted">Total</dt>
                                <dd class="mt-1 font-semibold"><x-money :value="$purchase->total_amount" /></dd>
                            </div>
                            <div class="text-right">
                                <dt class="text-xs text-muted">{{ bccomp($remaining, '0', 2) > 0 ? 'Sisa' : 'Dibayar' }}</dt>
                                <dd class="mt-1 font-semibold">
                                    <x-money :value="bccomp($remaining, '0', 2) > 0 ? $remaining : $paid" />
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-3">
                            <a href="{{ route('purchases.show', $purchase) }}" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                                Lihat
                            </a>

                            @if ($purchase->status === \App\Enums\PurchaseStatus::Draft)
                                <a href="{{ route('purchases.edit', $purchase) }}" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                                    Edit
                                </a>
                            @endif
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $purchases->links() }}
            </div>
        @endif
    </div>
@endsection
