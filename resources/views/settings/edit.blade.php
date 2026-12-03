@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Pengaturan warung</h1>
            <p class="mt-1 text-sm text-muted">Identitas dasar yang tampil di aplikasi.</p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-input name="business_name" label="Nama warung" :value="old('business_name', $values['business_name'])" required />

                <x-input name="business_phone" label="Nomor telepon" :value="old('business_phone', $values['business_phone'])" autocomplete="tel" />

                <div>
                    <label for="business_address" class="mb-1.5 block text-sm font-medium text-ink">Alamat</label>
                    <textarea
                        id="business_address"
                        name="business_address"
                        rows="3"
                        class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                    >{{ old('business_address', $values['business_address']) }}</textarea>
                    @error('business_address')
                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <x-input name="business_timezone" label="Timezone tampilan" :value="old('business_timezone', $values['business_timezone'])" required placeholder="Asia/Jakarta" />

                <div>
                    <label for="currency" class="mb-1.5 block text-sm font-medium text-ink">Mata uang</label>
                    <select
                        id="currency"
                        name="currency"
                        class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                    >
                        <option value="IDR" @selected(old('currency', $values['currency']) === 'IDR')>IDR — Rupiah</option>
                    </select>
                    @error('currency')
                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <x-primary-button>Simpan pengaturan</x-primary-button>
            </form>
        </x-card>

        <x-card>
            <h2 class="text-base font-semibold">Fitur</h2>
            <p class="mt-1 text-sm text-muted">Flag berikut mengikuti konfigurasi aplikasi, bukan input bebas.</p>

            <dl class="mt-4 space-y-3 text-sm">
                @foreach ([
                    'cash_sessions' => 'Sesi kas',
                    'supplier_payments' => 'Pembayaran supplier',
                    'discounts' => 'Diskon',
                    'sale_refunds' => 'Refund penjualan',
                    'multi_cash_drawer' => 'Multi laci kas',
                ] as $key => $label)
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">{{ $label }}</dt>
                        <dd>
                            <x-badge :variant="config('dapurkita.features.'.$key) ? 'success' : 'neutral'">
                                {{ config('dapurkita.features.'.$key) ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </x-card>
    </div>
@endsection
