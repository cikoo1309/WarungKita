@extends('layouts.app')

@section('title', 'Tambah Bahan')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('inventory.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                ← Kembali ke stok
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight">Tambah bahan</h1>
            <p class="mt-1 text-sm text-muted">Buat data bahan baku yang akan dipantau stoknya.</p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('ingredients.store') }}" class="space-y-4">
                @csrf

                <x-input name="name" label="Nama bahan" :value="old('name')" required maxlength="150" placeholder="Contoh: Beras" />

                <x-input
                    name="base_unit"
                    label="Satuan dasar"
                    :value="old('base_unit')"
                    required
                    maxlength="20"
                    placeholder="Contoh: g, ml, pcs"
                />
                <p class="-mt-2 text-xs leading-5 text-muted">Satuan dasar tidak dapat diubah setelah bahan dibuat. Tambahkan satuan lain dari halaman detail.</p>

                <x-input
                    name="minimum_stock"
                    label="Stok minimum"
                    type="number"
                    :value="old('minimum_stock', 0)"
                    min="0"
                    step="0.0001"
                />

                <div class="border-t border-stone-100 pt-4">
                    <h2 class="text-base font-semibold">Saldo awal</h2>
                    <p class="mt-1 text-sm leading-6 text-muted">Opsional. Saldo awal dicatat sebagai pergerakan stok dan hanya dapat diisi satu kali.</p>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <x-input
                            name="opening_stock"
                            label="Jumlah awal"
                            type="number"
                            :value="old('opening_stock', 0)"
                            min="0"
                            step="0.0001"
                        />

                        <x-input
                            name="opening_unit_cost"
                            label="Biaya per satuan"
                            type="number"
                            :value="old('opening_unit_cost')"
                            min="0"
                            step="0.000001"
                            placeholder="Opsional"
                        />
                    </div>

                    <div class="mt-3">
                        <label for="opening_notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan saldo awal</label>
                        <textarea id="opening_notes" name="opening_notes" rows="2" maxlength="2000" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Opsional">{{ old('opening_notes') }}</textarea>
                        @error('opening_notes') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 pt-2">
                    <x-primary-button>Simpan bahan</x-primary-button>
                    <a href="{{ route('inventory.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
                        Batal
                    </a>
                </div>
            </form>
        </x-card>
    </div>
@endsection
