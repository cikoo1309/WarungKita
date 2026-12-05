@extends('layouts.app')

@section('title', 'Bukti Transaksi')

@section('content')
    @php
        $totalChange = '0.00';

        foreach ($sale->payments as $payment) {
            if ($payment->change_amount !== null) {
                $totalChange = bcadd($totalChange, (string) $payment->change_amount, 2);
            }
        }
    @endphp

    <style>
        @@media print {
            header,
            nav {
                display: none !important;
            }

            main {
                padding: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            body {
                background: #fff;
            }
        }
    </style>

    <div class="space-y-5">
        <div class="no-print flex items-start justify-between gap-3">
            <div>
                <a href="{{ route('cashier.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                    ← Kembali ke kasir
                </a>
                <h1 class="mt-2 text-2xl font-bold tracking-tight">Bukti transaksi</h1>
            </div>

            <a href="{{ route('cashier.history') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
                Riwayat
            </a>
        </div>

        <x-card class="space-y-4">
            <div class="text-center">
                <p class="text-lg font-bold">{{ $businessName }}</p>
                <p class="mt-1 text-sm text-muted">{{ $sale->invoice_number }}</p>
                <p class="mt-1 text-sm text-muted">
                    {{ $sale->sold_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                    · {{ $sale->user?->name ?? 'Kasir tidak ditemukan' }}
                </p>
                <div class="mt-2 flex justify-center">
                    <x-badge :variant="$sale->status === \App\Enums\SaleStatus::Completed ? 'success' : 'danger'">
                        {{ $sale->status->label() }}
                    </x-badge>
                </div>
            </div>

            @if ($sale->status === \App\Enums\SaleStatus::Void)
                <x-alert variant="error">
                    Dibatalkan {{ $sale->voided_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                    oleh {{ $sale->voidedBy?->name ?? 'pengguna tidak ditemukan' }}.
                    @if ($sale->void_reason)
                        Alasan: {{ $sale->void_reason }}
                    @endif
                </x-alert>
            @endif

            <div class="space-y-3 border-y border-dashed border-stone-200 py-3">
                @foreach ($sale->items as $item)
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">{{ $item->product_name }}</p>
                            <p class="mt-0.5 text-xs text-muted">
                                <x-quantity :value="$item->quantity" /> × <x-money :value="$item->unit_price" />
                                @if ($item->cogs_status === \App\Enums\CostStatus::Unknown)
                                    · HPP belum diketahui
                                @endif
                            </p>
                        </div>
                        <p class="shrink-0 text-sm font-semibold"><x-money :value="$item->subtotal" /></p>
                    </div>
                @endforeach
            </div>

            <dl class="space-y-2 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-muted">Subtotal</dt>
                    <dd><x-money :value="$sale->subtotal" /></dd>
                </div>

                @if (bccomp((string) $sale->discount_amount, '0', 2) > 0)
                    <div class="flex items-center justify-between">
                        <dt class="text-muted">Diskon</dt>
                        <dd>-<x-money :value="$sale->discount_amount" /></dd>
                    </div>
                @endif

                <div class="flex items-center justify-between border-t border-stone-100 pt-2 text-base font-bold">
                    <dt>Total</dt>
                    <dd><x-money :value="$sale->total_amount" /></dd>
                </div>
            </dl>

            <div class="space-y-2 border-t border-dashed border-stone-200 pt-3 text-sm">
                @foreach ($sale->payments as $payment)
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $payment->method->label() }}</p>
                            @if ($payment->reference_number)
                                <p class="text-xs text-muted">Ref: {{ $payment->reference_number }}</p>
                            @endif
                            @if ($payment->method->isCash() && $payment->amount_received !== null)
                                <p class="text-xs text-muted">
                                    Diterima <x-money :value="$payment->amount_received" />
                                    @if ($payment->change_amount !== null && bccomp((string) $payment->change_amount, '0', 2) > 0)
                                        · Kembali <x-money :value="$payment->change_amount" />
                                    @endif
                                </p>
                            @endif
                            <p class="text-xs text-muted">
                                Dikonfirmasi {{ $payment->confirmedBy?->name ?? $sale->user?->name ?? '-' }}
                                @if ($payment->confirmed_at)
                                    · {{ $payment->confirmed_at->timezone($businessTimezone)->format('d M Y H:i') }}
                                @endif
                            </p>
                        </div>
                        <p class="shrink-0 font-semibold"><x-money :value="$payment->amount" /></p>
                    </div>
                @endforeach

                @if (bccomp($totalChange, '0', 2) > 0)
                    <div class="flex items-center justify-between border-t border-stone-100 pt-2">
                        <span class="text-muted">Total kembalian</span>
                        <span class="font-semibold"><x-money :value="$totalChange" /></span>
                    </div>
                @endif
            </div>

            @if ($sale->notes)
                <p class="border-t border-stone-100 pt-3 text-sm leading-6 text-muted">{{ $sale->notes }}</p>
            @endif
        </x-card>

        <div class="no-print grid gap-2 sm:grid-cols-2">
            <x-secondary-button type="button" onclick="window.print()">Cetak / simpan PDF</x-secondary-button>
            <x-primary-button type="button" onclick="shareReceipt()">Bagikan bukti</x-primary-button>
        </div>

        @if ($sale->status === \App\Enums\SaleStatus::Completed && auth()->user()->isAdmin())
            <x-card class="no-print">
                <details>
                    <summary class="cursor-pointer text-sm font-semibold text-red-700">Batalkan transaksi</summary>

                    <p class="mt-2 text-sm leading-6 text-muted">
                        Pembatalan mengembalikan stok hanya untuk produk barang jadi. Produk tanpa stok jadi tidak dikembalikan otomatis.
                    </p>

                    <form method="POST" action="{{ route('sales.void', $sale) }}" class="mt-3 space-y-3" onsubmit="return confirm('Batalkan transaksi ini?')">
                        @csrf
                        <div>
                            <label for="void_reason" class="mb-1.5 block text-sm font-medium text-ink">Alasan pembatalan</label>
                            <textarea id="void_reason" name="reason" rows="2" required maxlength="2000" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Wajib diisi">{{ old('reason') }}</textarea>
                            @error('reason') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                            @error('sale') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>

                        <x-secondary-button type="submit">Batalkan transaksi</x-secondary-button>
                    </form>
                </details>
            </x-card>
        @endif
    </div>

    <script>
        function shareReceipt() {
            const text = @json('Bukti transaksi '.$sale->invoice_number.' — '.config('dapurkita.business_name'));

            if (navigator.share) {
                navigator.share({ title: 'Bukti transaksi', text: text }).catch(() => {});
                return;
            }

            window.print();
        }

        @if (session('clear_cart'))
            try {
                localStorage.removeItem(`dapurkita.cart.{{ auth()->id() }}`);
            } catch (error) {
                // Abaikan bila penyimpanan perangkat tidak tersedia.
            }
        @endif
    </script>
@endsection
