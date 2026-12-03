@php
    $isEdit = $supplier !== null;
@endphp

<form method="POST" action="{{ $isEdit ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="space-y-4">
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <x-input name="name" label="Nama pemasok" :value="old('name', $supplier?->name)" required maxlength="150" />

    <x-input name="phone" label="Nomor telepon" type="tel" :value="old('phone', $supplier?->phone)" maxlength="30" autocomplete="tel" />

    <div>
        <label for="address" class="mb-1.5 block text-sm font-medium text-ink">Alamat</label>
        <textarea
            id="address"
            name="address"
            rows="3"
            maxlength="2000"
            class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            placeholder="Opsional"
        >{{ old('address', $supplier?->address) }}</textarea>
        @error('address')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan</label>
        <textarea
            id="notes"
            name="notes"
            rows="3"
            maxlength="2000"
            class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            placeholder="Opsional"
        >{{ old('notes', $supplier?->notes) }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    @if ($isEdit)
        <p class="text-sm text-muted">
            Status pemasok saat ini:
            <span class="font-semibold text-ink">{{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}</span>.
            Ubah status dari daftar pemasok.
        </p>
    @endif

    <div class="flex flex-wrap gap-2 pt-2">
        <x-primary-button>Simpan</x-primary-button>
        <a href="{{ route('suppliers.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
            Batal
        </a>
    </div>
</form>
