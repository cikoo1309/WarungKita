@extends('layouts.app')

@section('title', 'Pengeluaran')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Pengeluaran operasional</h1>
                <p class="mt-1 text-sm text-muted">Catat biaya yang sudah dibayar, bukan pembelian persediaan.</p>
            </div>
            <a href="{{ route('expense-categories.index') }}" class="inline-flex min-h-10 items-center rounded-2xl border border-stone-200 bg-white px-4 text-sm font-semibold text-ink transition hover:bg-sage">
                Kategori
            </a>
        </div>

        @if ($cashSessionsEnabled)
            <x-alert variant="info">
                Pembayaran tunai memerlukan sesi kas aktif. Buka sesi dari halaman <a href="{{ route('cash-sessions.index') }}" class="font-semibold underline">Sesi kas</a>.
            </x-alert>
        @endif

        <div class="grid grid-cols-2 gap-3">
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Total periode</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$stats['total']" /></p>
                <p class="mt-1 text-xs text-muted">{{ $stats['count'] }} baris</p>
            </x-card>
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Tunai</p>
                <p class="mt-2 text-xl font-bold"><x-money :value="$stats['cash']" /></p>
                <p class="mt-1 text-xs text-muted">{{ $stats['void'] }} dibatalkan</p>
            </x-card>
        </div>

        <x-card>
            <h2 class="text-base font-semibold">Catat pengeluaran</h2>

            <form method="POST" action="{{ route('expenses.store') }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="expense_category_id" class="mb-1.5 block text-sm font-medium text-ink">Kategori</label>
                    <select id="expense_category_id" name="expense_category_id" required class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('expense_category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('expense_category_id')
                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="mb-1.5 block text-sm font-medium text-ink">Keterangan</label>
                    <textarea id="description" name="description" rows="2" required class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <x-input name="amount" label="Nominal" type="number" step="0.01" min="0.01" :value="old('amount')" required />

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-input name="expense_date" label="Tanggal pengeluaran" type="date" :value="old('expense_date', $defaultExpenseDate)" required />
                    <x-input name="paid_at" label="Dibayar pada" type="datetime-local" :value="old('paid_at', $defaultPaidAt)" required />
                </div>

                <div>
                    <label for="payment_method" class="mb-1.5 block text-sm font-medium text-ink">Metode pembayaran</label>
                    <select id="payment_method" name="payment_method" required class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                        @foreach ($methods as $method)
                            <option value="{{ $method->value }}" @selected(old('payment_method') === $method->value)>{{ $method->label() }}</option>
                        @endforeach
                    </select>
                    @error('payment_method')
                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-ink">Catatan</label>
                    <textarea id="notes" name="notes" rows="2" class="block w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink placeholder:text-stone-400 focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <x-primary-button>Simpan pengeluaran</x-primary-button>
            </form>
        </x-card>

        <div class="space-y-3">
            <h2 class="px-1 text-sm font-semibold">Daftar pengeluaran</h2>

            @include('reports.partials.period', ['action' => 'expenses.index'])

            <form method="GET" action="{{ route('expenses.index') }}" class="flex flex-wrap items-end gap-2">
                <input type="hidden" name="from" value="{{ $from }}">
                <input type="hidden" name="to" value="{{ $to }}">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari keterangan" class="min-h-10 min-w-36 flex-1 rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                <select name="category" class="min-h-10 rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink">
                    <option value="">Semua kategori</option>
                    @foreach ($allCategories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <select name="method" class="min-h-10 rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink">
                    <option value="">Semua metode</option>
                    @foreach ($methods as $methodOption)
                        <option value="{{ $methodOption->value }}" @selected($method === $methodOption->value)>{{ $methodOption->label() }}</option>
                    @endforeach
                </select>
                <select name="status" class="min-h-10 rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink">
                    <option value="">Semua status</option>
                    <option value="posted" @selected($status === 'posted')>Tercatat</option>
                    <option value="void" @selected($status === 'void')>Dibatalkan</option>
                </select>
                <x-secondary-button type="submit" class="min-h-10">Filter</x-secondary-button>
            </form>

            <x-card>
                @if ($expenses->isEmpty())
                    <p class="text-sm text-muted">Tidak ada pengeluaran pada filter ini.</p>
                @else
                    <ul class="divide-y divide-stone-100 text-sm">
                        @foreach ($expenses as $expense)
                            <li class="py-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-semibold">{{ $expense->description }}</p>
                                        <p class="text-xs text-muted">
                                            {{ $expense->category?->name }} · {{ $expense->expense_date?->format('d/m/Y') }} · {{ $expense->payment_method->label() }}
                                        </p>
                                        <p class="text-xs text-muted">Dicatat {{ $expense->user?->name }}</p>
                                        @if ($expense->void_reason)
                                            <p class="mt-1 text-xs text-red-700">Dibatalkan: {{ $expense->void_reason }}</p>
                                        @endif
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="font-semibold"><x-money :value="$expense->amount" /></p>
                                        <x-badge :variant="$expense->status->isPosted() ? 'success' : 'danger'">{{ $expense->status->label() }}</x-badge>
                                    </div>
                                </div>

                                @if ($expense->status->isPosted())
                                    <form method="POST" action="{{ route('expenses.void', $expense) }}" class="mt-2 flex flex-wrap items-end gap-2">
                                        @csrf
                                        <input type="text" name="reason" required placeholder="Alasan pembatalan" class="min-h-9 min-w-40 flex-1 rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
                                        <x-secondary-button type="submit" class="min-h-9 px-3 text-xs">Batalkan</x-secondary-button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4">
                        {{ $expenses->links() }}
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endsection
