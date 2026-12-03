@extends('layouts.app')

@section('title', 'Detail Pembelian')

@section('content')
    @php
        $isDraft = $purchase->status === \App\Enums\PurchaseStatus::Draft;
        $isPosted = $purchase->status === \App\Enums\PurchaseStatus::Posted;
        $isCancelled = $purchase->status === \App\Enums\PurchaseStatus::Cancelled;
        $canCancel = ! $isCancelled && ($isDraft || $purchase->payments->isEmpty());
        $paymentLabels = [
            'unpaid' => 'Belum dibayar',
            'partially_paid' => 'Dibayar sebagian',
            'paid' => 'Lunas',
        ];
        $paymentVariants = [
            'unpaid' => 'danger',
            'partially_paid' => 'warning',
            'paid' => 'success',
        ];
    @endphp

    <div class="space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <a href="{{ route('purchases.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                    ← Kembali ke pembelian
                </a>
                <h1 class="mt-2 truncate text-2xl font-bold tracking-tight">{{ $purchase->invoice_number }}</h1>
                <p class="mt-1 text-sm text-muted">
                    {{ $purchase->supplier?->name ?? 'Tanpa pemasok' }}
                    · {{ $purchase->purchased_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                </p>
            </div>

            @if ($isDraft)
                <a href="{{ route('purchases.edit', $purchase) }}" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
                    Edit
                </a>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-badge :variant="match ($purchase->status) {
                \App\Enums\PurchaseStatus::Draft => 'warning',
                \App\Enums\PurchaseStatus::Posted => 'success',
                default => 'neutral',
            }">
                {{ $purchase->status->label() }}
            </x-badge>

            @if ($isPosted)
                <x-badge :variant="$paymentVariants[$paymentStatus]">
                    {{ $paymentLabels[$paymentStatus] }}
                </x-badge>
            @endif

            <x-badge variant="info">{{ $purchase->items->count() }} item</x-badge>
        </div>

        <x-card>
            <dl class="grid grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs text-muted">Total pembelian</dt>
                    <dd class="mt-1 text-2xl font-bold"><x-money :value="$purchase->total_amount" /></dd>
                </div>
                <div class="text-right">
                    <dt class="text-xs text-muted">{{ $isPosted ? 'Sisa kewajiban' : 'Dibayar' }}</dt>
                    <dd class="mt-1 text-2xl font-bold"><x-money :value="$isPosted ? $remainingAmount : $paidAmount" /></dd>
                </div>
            </dl>

            @if ($isPosted)
                <p class="mt-4 border-t border-stone-100 pt-3 text-sm text-muted">
                    Dibayar <span class="font-semibold text-ink"><x-money :value="$paidAmount" /></span>
                    dari <span class="font-semibold text-ink"><x-money :value="$purchase->total_amount" /></span>.
                </p>
            @endif

            @if ($purchase->notes)
                <p class="mt-4 border-t border-stone-100 pt-3 text-sm leading-6 text-muted">{{ $purchase->notes }}</p>
            @endif
        </x-card>

        @if ($isCancelled)
            <x-alert variant="error">
                Dibatalkan {{ $purchase->cancelled_at?->timezone($businessTimezone)->format('d M Y H:i') }}.
                @if ($purchase->cancellation_reason)
                    Alasan: {{ $purchase->cancellation_reason }}
                @endif
            </x-alert>
        @endif

        @if ($isDraft)
            <x-card>
                <h2 class="text-base font-semibold">Posting pembelian</h2>
                <p class="mt-1 text-sm text-muted">Posting akan menambah stok dan memperbarui weighted average cost. Draft tidak mengubah stok.</p>

                <form method="POST" action="{{ route('purchases.post', $purchase) }}" class="mt-4" onsubmit="return confirm('Posting pembelian ini? Stok akan langsung bertambah.')">
                    @csrf
                    <x-primary-button>Posting sekarang</x-primary-button>
                </form>
            </x-card>
        @endif

        @if ($isPosted && $paymentEnabled)
            <x-card>
                <h2 class="text-base font-semibold">Catat pembayaran</h2>
                <p class="mt-1 text-sm text-muted">Pembayaran terpisah dari penerimaan stok dan tidak masuk expense operasional.</p>

                @if (bccomp($remainingAmount, '0', 2) > 0)
                    <form method="POST" action="{{ route('purchases.payments.store', $purchase) }}" class="mt-4 space-y-3">
                        @csrf

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="payment_amount" class="mb-1.5 block text-sm font-medium text-ink">Jumlah</label>
                                <input id="payment_amount" name="amount" type="number" value="{{ old('amount', $remainingAmount) }}" required min="0.01" step="0.01" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                @error('amount') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="payment_method" class="mb-1.5 block text-sm font-medium text-ink">Metode</label>
                                <select id="payment_method" name="method" required class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                    @foreach ($paymentMethods as $method)
                                        <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
                                    @endforeach
                                </select>
                                @error('method') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="payment_paid_at" class="mb-1.5 block text-sm font-medium text-ink">Waktu bayar</label>
                                <input id="payment_paid_at" name="paid_at" type="datetime-local" value="{{ old('paid_at') }}" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                @error('paid_at') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                                <p class="mt-1 text-xs text-muted">Kosongkan untuk waktu sekarang.</p>
                            </div>

                            <div>
                                <label for="payment_reference" class="mb-1.5 block text-sm font-medium text-ink">Nomor referensi</label>
                                <input id="payment_reference" name="reference_number" value="{{ old('reference_number') }}" maxlength="100" placeholder="Opsional" class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-3 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                @error('reference_number') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="payment_notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan</label>
                            <textarea id="payment_notes" name="notes" rows="2" maxlength="2000" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Opsional">{{ old('notes') }}</textarea>
                            @error('notes') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>

                        <x-primary-button>Simpan pembayaran</x-primary-button>
                    </form>
                @else
                    <x-alert variant="success" class="mt-4">Pembelian ini sudah lunas.</x-alert>
                @endif
            </x-card>
        @elseif ($isPosted && ! $paymentEnabled)
            <x-alert variant="info">Fitur pembayaran supplier sedang nonaktif.</x-alert>
        @endif

        <x-card>
            <h2 class="text-base font-semibold">Item pembelian</h2>

            <div class="mt-3 space-y-3">
                @foreach ($purchase->items as $item)
                    <div class="rounded-2xl border border-stone-100 px-4 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $item->stockItem?->name ?? 'Item tidak ditemukan' }}</p>
                                <p class="mt-0.5 text-sm text-muted">
                                    {{ rtrim(rtrim(number_format((float) $item->input_quantity, 4, ',', '.'), '0'), ',') }}
                                    {{ $item->input_unit_code }}
                                    → <x-quantity :value="$item->base_quantity" :unit="$item->stockItem?->base_unit" />
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    Harga <x-money :value="$item->unit_cost_input" /> / {{ $item->input_unit_code }}
                                    · Biaya dasar <x-money :value="$item->unit_cost_per_base" /> / {{ $item->stockItem?->base_unit }}
                                </p>
                            </div>

                            <div class="shrink-0 text-right">
                                <p class="font-semibold"><x-money :value="$item->subtotal" /></p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>

        @if ($purchase->payments->isNotEmpty())
            <x-card>
                <h2 class="text-base font-semibold">Riwayat pembayaran</h2>

                <div class="mt-3 space-y-3">
                    @foreach ($purchase->payments as $payment)
                        @php
                            $isConfirmed = $payment->confirmation_status === \App\Enums\PaymentConfirmationStatus::Confirmed;
                            $isReversed = $payment->confirmation_status === \App\Enums\PaymentConfirmationStatus::Reversed;
                        @endphp

                        <div class="rounded-2xl border border-stone-100 px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-semibold"><x-money :value="$payment->amount" /></p>
                                        <x-badge :variant="$isConfirmed ? 'success' : ($isReversed ? 'danger' : 'warning')">
                                            {{ $payment->confirmation_status->label() }}
                                        </x-badge>
                                    </div>
                                    <p class="mt-1 text-xs text-muted">
                                        {{ $payment->method->label() }}
                                        · {{ $payment->paid_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                                        · {{ $payment->user?->name ?? 'Pengguna dihapus' }}
                                    </p>
                                    @if ($payment->reference_number)
                                        <p class="mt-1 text-xs text-muted">Ref: {{ $payment->reference_number }}</p>
                                    @endif
                                    @if ($payment->notes)
                                        <p class="mt-1 text-sm leading-6 text-muted">{{ $payment->notes }}</p>
                                    @endif
                                </div>
                            </div>

                            @if ($payment->reversals->isNotEmpty())
                                <div class="mt-3 border-t border-stone-100 pt-3">
                                    @foreach ($payment->reversals as $reversal)
                                        <p class="text-xs text-muted">
                                            Dibalik {{ $reversal->reversed_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                                            oleh {{ $reversal->reversedBy?->name ?? 'Pengguna dihapus' }}:
                                            {{ $reversal->reason }}
                                        </p>
                                    @endforeach
                                </div>
                            @endif

                            @if ($isConfirmed && $paymentEnabled)
                                <details class="mt-3 border-t border-stone-100 pt-3">
                                    <summary class="cursor-pointer text-sm font-semibold text-red-700">Balik pembayaran</summary>

                                    <form method="POST" action="{{ route('purchases.payments.reverse', [$purchase, $payment]) }}" class="mt-3 space-y-3" onsubmit="return confirm('Balik pembayaran ini?')">
                                        @csrf
                                        <div>
                                            <label for="reason_{{ $payment->id }}" class="mb-1.5 block text-sm font-medium text-ink">Alasan</label>
                                            <textarea id="reason_{{ $payment->id }}" name="reason" rows="2" required maxlength="2000" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Wajib diisi">{{ old('reason') }}</textarea>
                                            @error('reason') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                                        </div>

                                        <x-secondary-button type="submit">Balik pembayaran</x-secondary-button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-card>
        @endif

        @if ($canCancel)
            <x-card>
                <details>
                    <summary class="cursor-pointer text-sm font-semibold text-red-700">Batalkan pembelian</summary>

                    <p class="mt-2 text-sm leading-6 text-muted">
                        @if ($isPosted)
                            Stok akan dikembalikan dan pembelian dibatalkan. Pembatalan ditolak jika stok sudah tidak mencukupi.
                        @else
                            Draf akan dibatalkan tanpa mengubah stok.
                        @endif
                    </p>

                    <form method="POST" action="{{ route('purchases.cancel', $purchase) }}" class="mt-3 space-y-3" onsubmit="return confirm('Batalkan pembelian ini?')">
                        @csrf
                        <div>
                            <label for="cancellation_reason" class="mb-1.5 block text-sm font-medium text-ink">Alasan pembatalan</label>
                            <textarea id="cancellation_reason" name="reason" rows="2" required maxlength="2000" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Wajib diisi">{{ old('reason') }}</textarea>
                            @error('reason') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>

                        <x-secondary-button type="submit">Batalkan pembelian</x-secondary-button>
                    </form>
                </details>
            </x-card>
        @endif
    </div>
@endsection
