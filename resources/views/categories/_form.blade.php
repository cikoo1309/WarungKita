@php
    $isEdit = $category !== null;
@endphp

<form method="POST" action="{{ $isEdit ? route('categories.update', $category) : route('categories.store') }}" class="space-y-4">
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <x-input name="name" label="Nama kategori" :value="old('name', $category?->name)" required maxlength="100" />

    <x-input name="sort_order" label="Urutan tampil" type="number" :value="old('sort_order', $category?->sort_order ?? 0)" min="0" step="1" />

    @if ($isEdit)
        <p class="text-sm text-muted">
            Status kategori saat ini:
            <span class="font-semibold text-ink">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span>.
            Ubah status dari daftar kategori.
        </p>
    @endif

    <div class="flex flex-wrap gap-2 pt-2">
        <x-primary-button>Simpan</x-primary-button>
        <a href="{{ route('categories.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
            Batal
        </a>
    </div>
</form>
