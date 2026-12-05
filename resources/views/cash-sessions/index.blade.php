@extends('layouts.app')

@section('title', 'Sesi Kas')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Sesi kas</h1>
                <p class="mt-1 text-sm text-muted">Cocokkan uang tunai laci dengan transaksi tercatat.</p>
            </div>
            <a href="{{ route('expenses.index') }}" class="inline-flex min-h-10 items-center rounded-2xl border border-stone-200 bg-white px-4 text-sm font-semibold text-ink transition hover:bg-sage">
                Pengeluaran
            </a>
        </div>

        @if ($active === null)
            <x-card>
                <h2 class="text-base font-semibold">Buka sesi kas</h2>
                <p class="mt-1 text-sm text-muted">Hanya satu sesi kas yang boleh terbuka pada satu waktu.</p>

                <form method="POST" action="{{ route('cash-sessions.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <x-input name="opening_cash" label="Saldo awal kas" type="number" step="0.01" min="0" :value="$defaultOpeningCash" required />
                    <div>
                        <label for="notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan</label>
                        <textarea id="notes" name="notes" rows="2" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-primary-button>Buka sesi</x-primary-button>
                </form>
            </x-card>
        @else
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Sesi terbuka</p>
                        <h2 class="mt-1 text-lg font-bold">#{{ $active->id }} · {{ $active->opened_at->timezone($timezone)->format('d/m/Y H:i') }}</h2>
                        <p class="mt-1 text-sm text-muted">Dibuka oleh {{ $active->opener?->name ?? '-' }}</p>
                    </div>
                    <x-badge variant="success">{{ $active->status->label() }}</x-badge>
                </div>

                <dl class="mt-4 space-y-2 border-t border-stone-100 pt-4 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Saldo awal</dt>
                        <dd class="font-semibold"><x-money :value="$breakdown['opening_cash']" /></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Penjualan tunai</dt>
                        <dd class="font-semibold"><x-money :value="$breakdown['cash_sales']" /></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Pembalik pembayaran pemasok</dt>
                        <dd class="font-semibold"><x-money :value="$breakdown['cash_supplier_reversals']" /></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Pembayaran pemasok tunai</dt>
                        <dd class="font-semibold"><x-money :value="$breakdown['cash_supplier_payments']" /></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Pengeluaran tunai</dt>
                        <dd class="font-semibold"><x-money :value="$breakdown['cash_expenses']" /></dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-stone-100 pt-2 text-base">
                        <dt class="font-semibold">Kas yang diharapkan</dt>
                        <dd class="font-bold"><x-money :value="$breakdown['expected']" /></dd>
                    </div>
                </dl>

                <form method="POST" action="{{ route('cash-sessions.close', $active) }}" class="mt-5 space-y-4 border-t border-stone-100 pt-4">
                    @csrf
                    <x-input name="counted_cash" label="Uang fisik hasil hitung" type="number" step="0.01" min="0" :value="old('counted_cash', $defaultCountedCash)" required />
                    <div>
                        <label for="close_notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan penutupan</label>
                        <textarea id="close_notes" name="notes" rows="2" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Wajib jika ada selisih">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                        @error('counted_cash')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-primary-button>Tutup sesi</x-primary-button>
                </form>
            </x-card>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-card>
                    <h2 class="text-base font-semibold">Penjualan tunai</h2>

                    @if ($payments->isEmpty())
                        <p class="mt-3 text-sm text-muted">Belum ada pembayaran tunai pada sesi ini.</p>
                    @else
                        <ul class="mt-3 divide-y divide-stone-100 text-sm">
                            @foreach ($payments as $payment)
                                <li class="flex items-center justify-between gap-3 py-2">
                                    <span class="min-w-0 truncate">{{ $payment->sale?->invoice_number ?? 'Transaksi' }}</span>
                                    <span class="shrink-0 font-semibold"><x-money :value="$payment->amount" /></span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>

                <x-card>
                    <h2 class="text-base font-semibold">Pengeluaran tunai</h2>

                    @if ($expenses->isEmpty())
                        <p class="mt-3 text-sm text-muted">Belum ada pengeluaran tunai pada sesi ini.</p>
                    @else
                        <ul class="mt-3 divide-y divide-stone-100 text-sm">
                            @foreach ($expenses as $expense)
                                <li class="flex items-center justify-between gap-3 py-2">
                                    <span class="min-w-0">
                                        <span class="block truncate">{{ $expense->description }}</span>
                                        <span class="block text-xs text-muted">{{ $expense->category?->name }}</span>
                                    </span>
                                    <span class="shrink-0 font-semibold"><x-money :value="$expense->amount" /></span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>

                <x-card>
                    <h2 class="text-base font-semibold">Pembayaran pemasok tunai</h2>

                    @if ($purchasePayments->isEmpty())
                        <p class="mt-3 text-sm text-muted">Belum ada pembayaran pemasok tunai pada sesi ini.</p>
                    @else
                        <ul class="mt-3 divide-y divide-stone-100 text-sm">
                            @foreach ($purchasePayments as $payment)
                                <li class="flex items-center justify-between gap-3 py-2">
                                    <span class="min-w-0 truncate">{{ $payment->purchase?->invoice_number ?? 'Pembelian' }}</span>
                                    <span class="shrink-0 font-semibold"><x-money :value="$payment->amount" /></span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>

                <x-card>
                    <h2 class="text-base font-semibold">Pembalik pembayaran pemasok</h2>

                    @if ($reversals->isEmpty())
                        <p class="mt-3 text-sm text-muted">Belum ada pembalik pembayaran pada sesi ini.</p>
                    @else
                        <ul class="mt-3 divide-y divide-stone-100 text-sm">
                            @foreach ($reversals as $reversal)
                                <li class="flex items-center justify-between gap-3 py-2">
                                    <span class="min-w-0 truncate">{{ $reversal->payment?->purchase?->invoice_number ?? 'Pembelian' }}</span>
                                    <span class="shrink-0 font-semibold"><x-money :value="$reversal->amount" /></span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>
        @endif

        <x-card>
            <h2 class="text-base font-semibold">Riwayat sesi</h2>

            @if ($sessions->isEmpty())
                <p class="mt-3 text-sm text-muted">Belum ada sesi yang ditutup.</p>
            @else
                <ul class="mt-3 divide-y divide-stone-100 text-sm">
                    @foreach ($sessions as $session)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold">#{{ $session->id }} · {{ $session->closed_at?->timezone($timezone)->format('d/m/Y H:i') }}</p>
                                    <p class="text-xs text-muted">Dibuka {{ $session->opener?->name }} · ditutup {{ $session->closer?->name }}</p>
                                    @if ($session->notes)
                                        <p class="mt-1 text-xs text-muted">{{ $session->notes }}</p>
                                    @endif
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="font-semibold"><x-money :value="$session->counted_cash" /></p>
                                    @php
                                        $diff = (string) $session->cash_difference;
                                        $diffVariant = bccomp($diff, '0', 2) === 0 ? 'success' : 'danger';
                                    @endphp
                                    <x-badge :variant="$diffVariant">Selisih <x-money :value="$diff" /></x-badge>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4">
                    {{ $sessions->links() }}
                </div>
            @endif
        </x-card>
    </div>
@endsection
