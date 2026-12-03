@extends('layouts.app')

@section('title', 'Edit Bahan')

@section('content')
    <div class="space-y-5">
        <div>
            <a href="{{ route('inventory.show', $stockItem) }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                ← Kembali ke detail stok
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight">Edit bahan</h1>
            <p class="mt-1 text-sm text-muted">Perbarui nama, batas minimum, atau status bahan.</p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('ingredients.update', $stockItem) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <p class="text-sm font-medium text-ink">Satuan dasar</p>
                    <p class="mt-1 rounded-2xl bg-canvas px-4 py-3 text-sm text-muted">
                        {{ $stockItem->base_unit }} · tidak dapat diubah
                    </p>
                </div>

                <x-input name="name" label="Nama bahan" :value="old('name', $stockItem->name)" required maxlength="150" />

                <x-input
                    name="minimum_stock"
                    label="Stok minimum"
                    type="number"
                    :value="old('minimum_stock', $stockItem->minimum_stock)"
                    min="0"
                    step="0.0001"
                />

                <div class="flex items-center gap-3 rounded-2xl border border-stone-200 bg-white px-4 py-3">
                    <input type="hidden" name="is_active" value="0">
                    <input
                        id="is_active"
                        name="is_active"
                        type="checkbox"
                        value="1"
                        @checked(old('is_active', $stockItem->is_active))
                        class="size-5 rounded border-stone-300 text-ink focus:ring-ink"
                    >
                    <label for="is_active" class="text-sm font-medium text-ink">
                        Bahan aktif
                    </label>
                </div>

                <div class="flex flex-wrap gap-2 pt-2">
                    <x-primary-button>Simpan perubahan</x-primary-button>
                    <a href="{{ route('inventory.show', $stockItem) }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
                        Batal
                    </a>
                </div>
            </form>
        </x-card>
    </div>
@endsection
