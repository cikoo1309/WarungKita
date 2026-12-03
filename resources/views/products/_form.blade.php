@php
    $isEdit = $product !== null;
    $trackingMode = old('stock_tracking_mode', $product?->stock_tracking_mode?->value ?? \App\Enums\ProductTrackingMode::NotTracked->value);
    $usesFinishedStock = $trackingMode === \App\Enums\ProductTrackingMode::FinishedStock->value;
@endphp

<form method="POST" action="{{ $isEdit ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data" class="space-y-4">
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <label for="category_id" class="mb-1.5 block text-sm font-medium text-ink">Kategori</label>
        <select
            id="category_id"
            name="category_id"
            required
            class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            @error('category_id') aria-invalid="true" @enderror
        >
            <option value="">Pilih kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->id)>
                    {{ $category->name }}{{ $category->is_active ? '' : ' (nonaktif)' }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <x-input name="name" label="Nama produk" :value="old('name', $product?->name)" required maxlength="150" />

    <x-input
        name="sku"
        label="SKU"
        :value="old('sku', $product?->sku)"
        maxlength="50"
        placeholder="Opsional, contoh: NASGOR-01"
        class="uppercase"
    />

    <x-input
        name="selling_price"
        label="Harga jual"
        type="number"
        :value="old('selling_price', $product?->selling_price ?? 0)"
        required
        min="0"
        step="0.01"
    />

    <div>
        <label for="description" class="mb-1.5 block text-sm font-medium text-ink">Deskripsi</label>
        <textarea
            id="description"
            name="description"
            rows="3"
            maxlength="5000"
            class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            placeholder="Opsional"
        >{{ old('description', $product?->description) }}</textarea>
        @error('description')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="stock_tracking_mode" class="mb-1.5 block text-sm font-medium text-ink">Pelacakan stok</label>
        <select
            id="stock_tracking_mode"
            name="stock_tracking_mode"
            required
            class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            @error('stock_tracking_mode') aria-invalid="true" @enderror
        >
            @foreach (\App\Enums\ProductTrackingMode::cases() as $mode)
                <option value="{{ $mode->value }}" @selected($trackingMode === $mode->value)>
                    {{ $mode->label() }}
                </option>
            @endforeach
        </select>
        @error('stock_tracking_mode')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs leading-5 text-muted">
            Stok produk jadi membuat data stok otomatis. Stok awal diisi pada tahap inventaris.
        </p>
    </div>

    <div id="stock-tracking-fields" class="space-y-4 {{ $usesFinishedStock ? '' : 'hidden' }}">
        <x-input
            name="base_unit"
            label="Satuan dasar"
            :value="old('base_unit', $product?->stockItem?->base_unit)"
            maxlength="20"
            placeholder="Contoh: pcs, porsi, gelas"
        />

        <x-input
            name="minimum_stock"
            label="Stok minimum"
            type="number"
            :value="old('minimum_stock', $product?->stockItem?->minimum_stock ?? 0)"
            min="0"
            step="0.0001"
        />
    </div>

    <div>
        <label for="image" class="mb-1.5 block text-sm font-medium text-ink">Foto produk</label>

        @if ($product?->image_path)
            <img
                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path) }}"
                alt=""
                class="mb-3 size-20 rounded-2xl object-cover"
            >
        @endif

        <input
            id="image"
            name="image"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm text-ink file:mr-3 file:rounded-xl file:border-0 file:bg-sage file:px-3 file:py-2 file:text-sm file:font-semibold file:text-ink"
            @error('image') aria-invalid="true" @enderror
        >
        @error('image')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
        <p class="mt-1.5 text-xs text-muted">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
    </div>

    <div class="flex items-center gap-3 rounded-2xl border border-stone-200 bg-white px-4 py-3">
        <input type="hidden" name="is_available" value="0">
        <input
            id="is_available"
            name="is_available"
            type="checkbox"
            value="1"
            @checked(old('is_available', $product?->is_available ?? true))
            class="size-5 rounded border-stone-300 text-ink focus:ring-ink"
        >
        <label for="is_available" class="text-sm font-medium text-ink">
            Tersedia untuk dijual
        </label>
    </div>

    <div class="flex flex-wrap gap-2 pt-2">
        <x-primary-button>Simpan</x-primary-button>
        <a href="{{ route('products.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
            Batal
        </a>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const mode = document.getElementById('stock_tracking_mode');
        const fields = document.getElementById('stock-tracking-fields');
        const baseUnit = document.getElementById('base_unit');

        if (! mode || ! fields || ! baseUnit) {
            return;
        }

        const sync = function () {
            const usesFinishedStock = mode.value === '{{ \App\Enums\ProductTrackingMode::FinishedStock->value }}';

            fields.classList.toggle('hidden', ! usesFinishedStock);
            baseUnit.required = usesFinishedStock;
        };

        mode.addEventListener('change', sync);
        sync();
    });
</script>
