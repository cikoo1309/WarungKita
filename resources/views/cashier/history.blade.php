@extends('layouts.app')

@section('title', 'Riwayat Penjualan')

@section('content')
    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Riwayat penjualan</h1>
                <p class="mt-1 text-sm text-muted">
                    {{ auth()->user()->isAdmin() ? 'Semua transaksi kasir.' : 'Transaksi yang Anda buat.' }}
                </p>
            </div>

            <a href="{{ route('cashier.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-stone-800">
                Kasir
            </a>
        </div>

        <section class="grid grid-cols-2 gap-3" aria-label="Ringkasan hari ini">
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Transaksi hari ini</p>
                <p class="mt-2 text-2xl font-bold">{{ $stats['today_count'] }}</p>
            </x-card>
            <x-card class="!p-4">
                <p class="text-xs font-medium text-muted">Omzet hari ini</p>
                <p class="mt-2 text-lg font-bold"><x-money :value="$stats['today_total']" /></p>
            </x-card>
        </section>

        <form method="GET" action="{{ route('cashier.history') }}" class="space-y-3">
            <div class="flex gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nomor invoice"
                    class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                >
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
                    Cari
                </button>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <label class="block text-xs font-medium text-muted">
                    Status
                    <select name="status" class="mt-1 block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\SaleStatus::cases() as $case)
                            <option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </label>

                @if (auth()->user()->isAdmin())
                    <label class="block text-xs font-medium text-muted">
                        Kasir
                        <select name="cashier_id" class="mt-1 block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none">
                            <option value="">Semua</option>
                            @foreach ($cashiers as $cashier)
                                <option value="{{ $cashier->id }}" @selected((int) $cashierId === $cashier->id)>{{ $cashier->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif

                <label class="block text-xs font-medium text-muted">
                    Dari tanggal
                    <input type="date" name="from" value="{{ $from }}" class="mt-1 block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none">
                </label>
                <label class="block text-xs font-medium text-muted">
                    Sampai tanggal
                    <input type="date" name="to" value="{{ $to }}" class="mt-1 block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none">
                </label>
            </div>
        </form>

        @if ($sales->isEmpty())
            <x-empty-state
                title="Belum ada transaksi"
                description="Transaksi yang selesai akan tampil di sini beserta bukti pembayarannya."
            >
                <a href="{{ route('cashier.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl bg-ink px-4 py-2.5 text-sm font-semibold text-white">
                    Buka kasir
                </a>
            </x-empty-state>
        @else
            <div class="space-y-3">
                @foreach ($sales as $sale)
                    <x-card class="!p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $sale->invoice_number }}</p>
                                <p class="mt-0.5 truncate text-sm text-muted">
                                    {{ $sale->sold_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                                    · {{ $sale->user?->name ?? 'Kasir tidak ditemukan' }}
                                </p>
                            </div>

                            <x-badge :variant="$sale->status === \App\Enums\SaleStatus::Completed ? 'success' : 'danger'">
                                {{ $sale->status->label() }}
                            </x-badge>
                        </div>

                        <dl class="mt-4 grid grid-cols-3 gap-3 border-t border-stone-100 pt-3 text-sm">
                            <div>
                                <dt class="text-xs text-muted">Item</dt>
                                <dd class="mt-1 font-semibold">{{ $sale->items_count }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted">Dibayar</dt>
                                <dd class="mt-1 font-semibold"><x-money :value="$sale->confirmed_paid_amount ?? 0" /></dd>
                            </div>
                            <div class="text-right">
                                <dt class="text-xs text-muted">Total</dt>
                                <dd class="mt-1 font-semibold"><x-money :value="$sale->total_amount" /></dd>
                            </div>
                        </dl>

                        <div class="mt-4 border-t border-stone-100 pt-3">
                            <a href="{{ route('cashier.show', $sale) }}" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                                Lihat bukti
                            </a>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
@endsection
