@extends('layouts.app')

@section('title', 'Kasir')

@section('content')
    <div
        id="pos"
        class="space-y-5"
        data-user-id="{{ auth()->id() }}"
    >
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Kasir</h1>
                <p class="mt-1 text-sm text-muted">Pilih produk, atur jumlah, lalu checkout.</p>
            </div>

            <a href="{{ route('cashier.history') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
                Riwayat
            </a>
        </div>

        @if ($errors->any())
            <x-alert variant="error">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if ($cashSessionRequired && ! $cashSessionActive)
            <x-alert variant="warning">
                Sesi kas belum dibuka. Minta admin membuka sesi kas sebelum menerima pembayaran tunai.
            </x-alert>
        @endif

        <p id="cart-stale-notice" class="hidden rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-200"></p>

        <section class="space-y-3" aria-label="Pilih produk">
            <div class="flex gap-2">
                <input
                    id="product-search"
                    type="search"
                    placeholder="Cari nama atau SKU produk"
                    class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                >
            </div>

            <div class="flex gap-2 overflow-x-auto pb-1" aria-label="Filter kategori">
                <button type="button" class="category-filter shrink-0 rounded-full bg-ink px-4 py-2 text-xs font-semibold text-white" data-category="all">
                    Semua
                </button>
                @foreach ($categories as $category)
                    <button type="button" class="category-filter shrink-0 rounded-full border border-stone-200 bg-white px-4 py-2 text-xs font-semibold text-ink transition hover:bg-sage" data-category="{{ $category->id }}">
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>

            @if ($products->isEmpty())
                <x-empty-state
                    title="Belum ada produk dijual"
                    description="Tambahkan produk aktif dan tersedia terlebih dahulu dari menu Produk."
                />
            @else
                <div id="product-grid" class="grid grid-cols-2 gap-3">
                    @foreach ($products as $product)
                        @php
                            $stockItem = $product->stockItem;
                            $isFinishedStock = $product->stock_tracking_mode === \App\Enums\ProductTrackingMode::FinishedStock;
                            $isOutOfStock = $isFinishedStock && ($stockItem === null || bccomp((string) $stockItem->current_stock, '0', 4) <= 0);
                        @endphp

                        <button
                            type="button"
                            class="product-card flex flex-col gap-2 rounded-2xl border border-stone-200 bg-white p-3 text-left transition hover:border-ink/30 hover:bg-sage/40 disabled:cursor-not-allowed disabled:opacity-60"
                            data-product-id="{{ $product->id }}"
                            data-name="{{ mb_strtolower($product->name) }}"
                            data-sku="{{ mb_strtolower((string) $product->sku) }}"
                            data-category="{{ $product->category_id }}"
                            @disabled($isOutOfStock)
                        >
                            <div class="flex aspect-square items-center justify-center rounded-xl bg-sage text-2xl font-bold text-ink/70">
                                {{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}
                            </div>

                            <div class="min-w-0">
                                <p class="line-clamp-2 text-sm font-semibold leading-5">{{ $product->name }}</p>
                                <p class="mt-1 text-sm font-bold"><x-money :value="$product->selling_price" /></p>
                            </div>

                            <div class="mt-auto flex flex-wrap items-center gap-1">
                                @if ($isFinishedStock)
                                    @if ($isOutOfStock)
                                        <x-badge variant="danger">Stok habis</x-badge>
                                    @else
                                        <x-badge variant="success">
                                            Stok <x-quantity :value="$stockItem->current_stock" :unit="$stockItem->base_unit" />
                                        </x-badge>
                                    @endif
                                @else
                                    <x-badge variant="neutral">Tanpa stok jadi</x-badge>
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>

                <p id="product-empty-filter" class="hidden text-center text-sm text-muted">Tidak ada produk yang cocok dengan pencarian.</p>
            @endif
        </section>

        <section class="space-y-3" aria-label="Keranjang">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold">Keranjang <span id="cart-count" class="text-sm font-normal text-muted"></span></h2>
                <button id="clear-cart" type="button" class="text-sm font-semibold text-red-700 transition hover:text-red-800">
                    Kosongkan
                </button>
            </div>

            <x-card>
                <p id="cart-empty" class="text-sm text-muted">Keranjang masih kosong. Pilih produk di atas.</p>
                <div id="cart-items" class="space-y-3"></div>

                <div id="cart-summary" class="mt-4 hidden border-t border-stone-100 pt-3">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-muted">Subtotal</span>
                        <span id="cart-subtotal" class="font-semibold"></span>
                    </div>
                    <div class="mt-2 flex items-center justify-between">
                        <span class="font-semibold">Total</span>
                        <span id="cart-total" class="text-lg font-bold"></span>
                    </div>
                </div>
            </x-card>
        </section>

        <form id="checkout-form" method="POST" action="{{ route('cashier.checkout') }}" class="hidden">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
            <div id="checkout-hidden"></div>

            <x-card class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold">Pembayaran</h2>
                    <button id="add-payment" type="button" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                        + Tambah pembayaran
                    </button>
                </div>

                <div id="payment-rows" class="space-y-3"></div>

                <div class="space-y-2 border-t border-stone-100 pt-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Tagihan</span>
                        <span id="payment-total" class="font-semibold"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Dialokasikan</span>
                        <span id="payment-allocated" class="font-semibold"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Selisih</span>
                        <span id="payment-difference" class="font-semibold"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Kembalian</span>
                        <span id="payment-change" class="font-semibold"></span>
                    </div>
                </div>

                <p id="payment-message" class="hidden text-sm text-red-700"></p>

                <div>
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan (opsional)</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="2000" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10" placeholder="Misalnya nama pelanggan atau catatan pesanan">{{ old('notes') }}</textarea>
                </div>

                <x-primary-button id="checkout-button" type="submit" class="w-full">
                    Checkout
                </x-primary-button>
            </x-card>
        </form>
    </div>

    <script>
        (() => {
            const pos = document.getElementById('pos');
            if (!pos) {
                return;
            }

            const userId = pos.dataset.userId;
            const cartKey = `dapurkita.cart.${userId}`;
            const products = @json($productData);
            const productMap = new Map(products.map((product) => [String(product.id), product]));
            const rupiah = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 2,
            });

            const elements = {
                search: document.getElementById('product-search'),
                grid: document.getElementById('product-grid'),
                emptyFilter: document.getElementById('product-empty-filter'),
                staleNotice: document.getElementById('cart-stale-notice'),
                cartEmpty: document.getElementById('cart-empty'),
                cartItems: document.getElementById('cart-items'),
                cartSummary: document.getElementById('cart-summary'),
                cartSubtotal: document.getElementById('cart-subtotal'),
                cartTotal: document.getElementById('cart-total'),
                cartCount: document.getElementById('cart-count'),
                clearCart: document.getElementById('clear-cart'),
                form: document.getElementById('checkout-form'),
                hidden: document.getElementById('checkout-hidden'),
                paymentRows: document.getElementById('payment-rows'),
                addPayment: document.getElementById('add-payment'),
                paymentTotal: document.getElementById('payment-total'),
                paymentAllocated: document.getElementById('payment-allocated'),
                paymentDifference: document.getElementById('payment-difference'),
                paymentChange: document.getElementById('payment-change'),
                paymentMessage: document.getElementById('payment-message'),
                checkoutButton: document.getElementById('checkout-button'),
                notes: document.getElementById('notes'),
            };

            let cart = loadCart();
            let payments = [
                { method: 'cash', amount: '', received: '', reference: '', confirmed: true, auto: true, receivedAuto: true },
            ];
            let submitting = false;
            let activeCategory = 'all';

            function loadCart() {
                try {
                    const stored = JSON.parse(localStorage.getItem(cartKey) ?? '[]');
                    return Array.isArray(stored) ? stored : [];
                } catch (error) {
                    return [];
                }
            }

            function saveCart() {
                localStorage.setItem(cartKey, JSON.stringify(cart));
            }

            function cartDetails() {
                return cart
                    .map((line) => ({ line, product: productMap.get(String(line.id)) }))
                    .filter((entry) => entry.product);
            }

            function totalCents() {
                return cartDetails().reduce((total, { line, product }) => {
                    return total + Math.round(parseFloat(product.price) * 100) * line.qty;
                }, 0);
            }

            function formatCents(cents) {
                return rupiah.format(cents / 100);
            }

            function maxStock(product) {
                if (product.mode !== 'finished_stock') {
                    return Infinity;
                }

                return Math.max(0, Math.floor(parseFloat(product.stock ?? '0')));
            }

            function sanitizeCart() {
                const notices = [];

                cart = cart
                    .map((line) => ({ id: String(line.id), qty: Math.max(1, Math.floor(Number(line.qty) || 1)) }))
                    .filter((line) => {
                        const product = productMap.get(line.id);

                        if (!product) {
                            notices.push('Satu produk di keranjang sudah tidak tersedia dan dihapus.');
                            return false;
                        }

                        const limit = maxStock(product);

                        if (line.qty > limit) {
                            line.qty = Math.max(0, limit);

                            if (line.qty === 0) {
                                notices.push(`${product.name} sudah habis dan dihapus dari keranjang.`);
                                return false;
                            }

                            notices.push(`Jumlah ${product.name} disesuaikan dengan stok tersedia.`);
                        }

                        return true;
                    });

                if (notices.length > 0) {
                    elements.staleNotice.textContent = [...new Set(notices)].join(' ');
                    elements.staleNotice.classList.remove('hidden');
                }
            }

            function renderCart() {
                const details = cartDetails();
                elements.cartItems.innerHTML = '';
                elements.cartEmpty.classList.toggle('hidden', details.length > 0);
                elements.cartSummary.classList.toggle('hidden', details.length === 0);
                elements.form.classList.toggle('hidden', details.length === 0);
                elements.cartCount.textContent = details.length === 0
                    ? ''
                    : `(${details.reduce((sum, entry) => sum + entry.line.qty, 0)} item)`;

                let subtotal = 0;

                details.forEach(({ line, product }) => {
                    const lineCents = Math.round(parseFloat(product.price) * 100) * line.qty;
                    subtotal += lineCents;

                    const row = document.createElement('div');
                    row.className = 'flex items-start justify-between gap-3 rounded-2xl border border-stone-100 px-4 py-3';
                    row.innerHTML = `
                        <div class="min-w-0">
                            <p class="truncate font-semibold">${escapeHtml(product.name)}</p>
                            <p class="mt-0.5 text-sm text-muted">${formatCents(Math.round(parseFloat(product.price) * 100))} × ${line.qty}</p>
                            <p class="mt-1 text-sm font-semibold">${formatCents(lineCents)}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <button type="button" data-action="decrease" data-id="${product.id}" class="flex size-9 items-center justify-center rounded-xl border border-stone-200 text-lg font-semibold transition hover:bg-sage" aria-label="Kurangi ${escapeHtml(product.name)}">−</button>
                            <span class="w-8 text-center text-sm font-semibold">${line.qty}</span>
                            <button type="button" data-action="increase" data-id="${product.id}" class="flex size-9 items-center justify-center rounded-xl border border-stone-200 text-lg font-semibold transition hover:bg-sage disabled:cursor-not-allowed disabled:opacity-50" aria-label="Tambah ${escapeHtml(product.name)}" ${line.qty >= maxStock(product) ? 'disabled' : ''}>+</button>
                            <button type="button" data-action="remove" data-id="${product.id}" class="ml-1 text-sm font-semibold text-red-700 transition hover:text-red-800" aria-label="Hapus ${escapeHtml(product.name)}">Hapus</button>
                        </div>
                    `;
                    elements.cartItems.appendChild(row);
                });

                elements.cartSubtotal.textContent = formatCents(subtotal);
                elements.cartTotal.textContent = formatCents(subtotal);
                elements.paymentTotal.textContent = formatCents(subtotal);
                saveCart();
                syncAutoPayments(subtotal);
                renderPayments(subtotal);
            }

            function syncAutoPayments(total) {
                if (payments.length !== 1) {
                    return;
                }

                const payment = payments[0];

                if (payment.method === 'cash' && payment.auto) {
                    payment.amount = (total / 100).toFixed(2);

                    if (payment.receivedAuto) {
                        payment.received = payment.amount;
                    }
                }
            }

            function renderPayments(total) {
                elements.paymentRows.innerHTML = '';

                payments.forEach((payment, index) => {
                    const row = document.createElement('div');
                    row.className = 'space-y-2 rounded-2xl border border-stone-100 p-3';
                    const methodOptions = [
                        ['cash', 'Tunai'],
                        ['bank_transfer', 'Transfer bank'],
                        ['qris', 'QRIS'],
                    ].map(([value, label]) => `<option value="${value}" ${payment.method === value ? 'selected' : ''}>${label}</option>`).join('');

                    row.innerHTML = `
                        <div class="flex items-center justify-between gap-2">
                            <select data-payment-index="${index}" data-field="method" class="min-h-10 w-full rounded-xl border border-stone-200 bg-white px-3 text-sm font-semibold text-ink focus:border-ink focus:outline-none">
                                ${methodOptions}
                            </select>
                            <button type="button" data-payment-index="${index}" data-field="remove" class="text-sm font-semibold text-red-700 ${payments.length === 1 ? 'invisible' : ''}">Hapus</button>
                        </div>
                        <div class="grid gap-2 ${payment.method === 'cash' ? 'grid-cols-2' : 'grid-cols-1'}">
                            <label class="block text-xs font-medium text-muted">
                                Nominal
                                <input type="number" inputmode="decimal" min="0" step="0.01" value="${payment.amount}" data-payment-index="${index}" data-field="amount" class="mt-1 block min-h-10 w-full rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none">
                            </label>
                            ${payment.method === 'cash' ? `
                                <label class="block text-xs font-medium text-muted">
                                    Uang diterima
                                    <input type="number" inputmode="decimal" min="0" step="0.01" value="${payment.received}" data-payment-index="${index}" data-field="received" class="mt-1 block min-h-10 w-full rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none">
                                </label>
                            ` : `
                                <label class="block text-xs font-medium text-muted">
                                    Referensi (opsional)
                                    <input type="text" maxlength="100" value="${escapeHtml(payment.reference)}" data-payment-index="${index}" data-field="reference" class="mt-1 block min-h-10 w-full rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none">
                                </label>
                            `}
                        </div>
                        ${payment.method === 'cash' ? '' : `
                            <label class="flex items-start gap-2 text-xs text-muted">
                                <input type="checkbox" data-payment-index="${index}" data-field="confirmed" class="mt-0.5 size-4 rounded border-stone-300" ${payment.confirmed ? 'checked' : ''}>
                                Saya sudah memeriksa dan mengonfirmasi pembayaran ini diterima.
                            </label>
                        `}
                    `;
                    elements.paymentRows.appendChild(row);
                });

                updatePaymentSummary(total);
            }

            function updatePaymentSummary(total) {
                const allocated = payments.reduce((sum, payment) => sum + Math.round((parseFloat(payment.amount) || 0) * 100), 0);
                const difference = total - allocated;
                const change = payments.reduce((sum, payment) => {
                    if (payment.method !== 'cash') {
                        return sum;
                    }

                    const amount = Math.round((parseFloat(payment.amount) || 0) * 100);
                    const received = Math.round((parseFloat(payment.received) || 0) * 100);

                    return sum + Math.max(0, received - amount);
                }, 0);

                elements.paymentTotal.textContent = formatCents(total);
                elements.paymentAllocated.textContent = formatCents(allocated);
                elements.paymentDifference.textContent = formatCents(difference);
                elements.paymentDifference.classList.toggle('text-red-700', difference !== 0);
                elements.paymentChange.textContent = formatCents(change);

                updatePaymentMessage(total, allocated);
            }

            function updatePaymentMessage(total, allocated) {
                let message = '';

                if (cart.length === 0) {
                    message = '';
                } else if (allocated !== total) {
                    message = differenceText(total, allocated);
                } else {
                    const invalidCash = payments.some((payment) => {
                        if (payment.method !== 'cash') {
                            return false;
                        }

                        const amount = Math.round((parseFloat(payment.amount) || 0) * 100);
                        const received = Math.round((parseFloat(payment.received) || 0) * 100);

                        return received < amount;
                    });
                    const unconfirmed = payments.some((payment) => payment.method !== 'cash' && !payment.confirmed);

                    if (invalidCash) {
                        message = 'Uang tunai yang diterima masih kurang dari nominal pembayaran.';
                    } else if (unconfirmed) {
                        message = 'Konfirmasi setiap pembayaran non-tunai terlebih dahulu.';
                    }
                }

                elements.paymentMessage.textContent = message;
                elements.paymentMessage.classList.toggle('hidden', message === '');
            }

            function differenceText(total, allocated) {
                if (allocated < total) {
                    return `Pembayaran kurang ${formatCents(total - allocated)}.`;
                }

                return `Pembayaran melebihi tagihan ${formatCents(allocated - total)}.`;
            }

            function addToCart(productId) {
                const product = productMap.get(String(productId));

                if (!product) {
                    return;
                }

                const existing = cart.find((line) => String(line.id) === String(productId));
                const limit = maxStock(product);

                if (existing) {
                    if (existing.qty >= limit) {
                        return;
                    }

                    existing.qty += 1;
                } else {
                    if (limit <= 0) {
                        return;
                    }

                    cart.push({ id: String(productId), qty: 1 });
                }

                renderCart();
            }

            function changeQuantity(productId, delta) {
                const line = cart.find((entry) => String(entry.id) === String(productId));

                if (!line) {
                    return;
                }

                const product = productMap.get(String(productId));
                const next = line.qty + delta;

                if (next <= 0) {
                    cart = cart.filter((entry) => entry !== line);
                } else {
                    line.qty = Math.min(next, maxStock(product));
                }

                renderCart();
            }

            function removeFromCart(productId) {
                cart = cart.filter((entry) => String(entry.id) !== String(productId));
                renderCart();
            }

            function applyProductFilters() {
                const query = elements.search.value.trim().toLowerCase();
                let visible = 0;

                document.querySelectorAll('.product-card').forEach((card) => {
                    const matchesQuery = query === ''
                        || card.dataset.name.includes(query)
                        || card.dataset.sku.includes(query);
                    const matchesCategory = activeCategory === 'all' || card.dataset.category === activeCategory;
                    const show = matchesQuery && matchesCategory;

                    card.classList.toggle('hidden', !show);
                    visible += show ? 1 : 0;
                });

                elements.emptyFilter?.classList.toggle('hidden', visible !== 0);
            }

            function buildCheckoutPayload() {
                elements.hidden.innerHTML = '';

                cartDetails().forEach(({ line }, index) => {
                    elements.hidden.appendChild(hiddenInput(`items[${index}][product_id]`, line.id));
                    elements.hidden.appendChild(hiddenInput(`items[${index}][quantity]`, line.qty));
                });

                payments.forEach((payment, index) => {
                    const amount = (Math.round((parseFloat(payment.amount) || 0) * 100) / 100).toFixed(2);
                    elements.hidden.appendChild(hiddenInput(`payments[${index}][method]`, payment.method));
                    elements.hidden.appendChild(hiddenInput(`payments[${index}][amount]`, amount));

                    if (payment.method === 'cash') {
                        const received = (Math.round((parseFloat(payment.received) || 0) * 100) / 100).toFixed(2);
                        elements.hidden.appendChild(hiddenInput(`payments[${index}][amount_received]`, received));
                    } else {
                        elements.hidden.appendChild(hiddenInput(`payments[${index}][confirmed]`, payment.confirmed ? '1' : '0'));

                        if (payment.reference.trim() !== '') {
                            elements.hidden.appendChild(hiddenInput(`payments[${index}][reference_number]`, payment.reference.trim()));
                        }
                    }
                });
            }

            function validateCheckout(total) {
                if (cart.length === 0) {
                    return 'Keranjang masih kosong.';
                }

                if (payments.some((payment) => (parseFloat(payment.amount) || 0) <= 0)) {
                    return 'Setiap baris pembayaran harus memiliki nominal lebih dari nol.';
                }

                const allocated = payments.reduce((sum, payment) => sum + Math.round((parseFloat(payment.amount) || 0) * 100), 0);

                if (allocated !== total) {
                    return differenceText(total, allocated);
                }

                for (const payment of payments) {
                    if (payment.method === 'cash') {
                        const amount = Math.round((parseFloat(payment.amount) || 0) * 100);
                        const received = Math.round((parseFloat(payment.received) || 0) * 100);

                        if (received < amount) {
                            return 'Uang tunai yang diterima masih kurang dari nominal pembayaran.';
                        }
                    } else if (!payment.confirmed) {
                        return 'Konfirmasi setiap pembayaran non-tunai terlebih dahulu.';
                    }
                }

                return '';
            }

            elements.search.addEventListener('input', applyProductFilters);

            document.querySelectorAll('.category-filter').forEach((button) => {
                button.addEventListener('click', () => {
                    activeCategory = button.dataset.category;

                    document.querySelectorAll('.category-filter').forEach((other) => {
                        const isActive = other === button;
                        other.classList.toggle('bg-ink', isActive);
                        other.classList.toggle('text-white', isActive);
                        other.classList.toggle('bg-white', !isActive);
                        other.classList.toggle('text-ink', !isActive);
                        other.classList.toggle('border', !isActive);
                        other.classList.toggle('border-stone-200', !isActive);
                    });

                    applyProductFilters();
                });
            });

            elements.grid?.addEventListener('click', (event) => {
                const card = event.target.closest('.product-card');

                if (card && !card.disabled) {
                    addToCart(card.dataset.productId);
                }
            });

            elements.cartItems.addEventListener('click', (event) => {
                const button = event.target.closest('button[data-action]');

                if (!button) {
                    return;
                }

                const { action, id } = button.dataset;

                if (action === 'increase') {
                    changeQuantity(id, 1);
                } else if (action === 'decrease') {
                    changeQuantity(id, -1);
                } else if (action === 'remove') {
                    removeFromCart(id);
                }
            });

            elements.clearCart.addEventListener('click', () => {
                if (cart.length === 0) {
                    return;
                }

                if (window.confirm('Kosongkan keranjang?')) {
                    cart = [];
                    renderCart();
                }
            });

            elements.paymentRows.addEventListener('input', (event) => {
                const index = Number(event.target.dataset.paymentIndex);

                if (Number.isNaN(index) || !payments[index]) {
                    return;
                }

                const field = event.target.dataset.field;

                if (field === 'amount') {
                    payments[index].amount = event.target.value;
                    payments[index].auto = false;

                    if (payments[index].receivedAuto) {
                        payments[index].received = event.target.value;
                    }
                } else if (field === 'received') {
                    payments[index].received = event.target.value;
                    payments[index].receivedAuto = false;
                } else if (field === 'reference') {
                    payments[index].reference = event.target.value;
                }

                updatePaymentSummary(totalCents());
            });

            elements.paymentRows.addEventListener('change', (event) => {
                const index = Number(event.target.dataset.paymentIndex);

                if (Number.isNaN(index) || !payments[index]) {
                    return;
                }

                const field = event.target.dataset.field;

                if (field === 'method') {
                    payments[index].method = event.target.value;
                    payments[index].confirmed = payments[index].method === 'cash';
                    payments[index].amount = '';
                    payments[index].received = '';
                    payments[index].auto = payments.length === 1;
                    payments[index].receivedAuto = payments.length === 1;
                } else if (field === 'confirmed') {
                    payments[index].confirmed = event.target.checked;
                }

                renderCart();
            });

            elements.paymentRows.addEventListener('click', (event) => {
                const button = event.target.closest('button[data-field="remove"]');

                if (!button) {
                    return;
                }

                payments.splice(Number(button.dataset.paymentIndex), 1);

                if (payments.length === 0) {
                    payments.push({ method: 'cash', amount: '', received: '', reference: '', confirmed: true, auto: true, receivedAuto: true });
                }

                renderCart();
            });

            elements.addPayment.addEventListener('click', () => {
                payments.forEach((payment) => {
                    payment.auto = false;
                    payment.receivedAuto = false;
                });
                payments.push({ method: 'bank_transfer', amount: '', received: '', reference: '', confirmed: false, auto: false, receivedAuto: false });
                renderCart();
            });

            elements.form.addEventListener('submit', (event) => {
                if (submitting) {
                    event.preventDefault();
                    return;
                }

                const total = totalCents();
                const message = validateCheckout(total);

                if (message !== '') {
                    event.preventDefault();
                    elements.paymentMessage.textContent = message;
                    elements.paymentMessage.classList.remove('hidden');
                    return;
                }

                buildCheckoutPayload();
                submitting = true;
                elements.checkoutButton.disabled = true;
                elements.checkoutButton.textContent = 'Memproses...';
            });

            function hiddenInput(name, value) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;

                return input;
            }

            function escapeHtml(value) {
                const div = document.createElement('div');
                div.textContent = value;

                return div.innerHTML;
            }

            sanitizeCart();
            renderCart();
            applyProductFilters();
        })();
    </script>
@endsection
