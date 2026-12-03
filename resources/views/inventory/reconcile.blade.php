@extends('layouts.app')

@section('title', 'Rekonsiliasi Stok')

@section('content')
    @php
        $sortedRows = $rows->sortBy(fn (array $row): int => $row['is_consistent'] ? 1 : 0)->values();
    @endphp

    <div class="space-y-5">
        <div>
            <a href="{{ route('inventory.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                ← Kembali ke stok
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight">Rekonsiliasi stok</h1>
            <p class="mt-1 text-sm text-muted">Bandingkan saldo tersimpan dengan jumlah seluruh pergerakan stok.</p>
        </div>

        @if ($mismatchCount === 0)
            <x-alert variant="success">
                Semua saldo stok konsisten dengan ledger pergerakan.
            </x-alert>
        @else
            <x-alert variant="error">
                {{ $mismatchCount }} item memiliki selisih saldo. Rekonsiliasi tidak mengubah data secara otomatis; catat penyesuaian setelah diperiksa.
            </x-alert>
        @endif

        @if ($sortedRows->isEmpty())
            <x-empty-state
                title="Belum ada data stok"
                description="Tambahkan bahan atau produk dengan pelacakan stok terlebih dahulu."
            />
        @else
            <div class="space-y-3">
                @foreach ($sortedRows as $row)
                    <x-card class="!p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $row['stock_item']->name }}</p>
                                <p class="mt-0.5 text-sm text-muted">
                                    {{ $row['stock_item']->type->label() }} · {{ $row['stock_item']->base_unit }}
                                </p>
                            </div>

                            <x-badge :variant="$row['is_consistent'] ? 'success' : 'danger'">
                                {{ $row['is_consistent'] ? 'Konsisten' : 'Selisih' }}
                            </x-badge>
                        </div>

                        <dl class="mt-4 grid grid-cols-3 gap-3 border-t border-stone-100 pt-3 text-sm">
                            <div>
                                <dt class="text-xs text-muted">Saldo tersimpan</dt>
                                <dd class="mt-1 font-semibold"><x-quantity :value="$row['current_stock']" /></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted">Ledger</dt>
                                <dd class="mt-1 font-semibold"><x-quantity :value="$row['ledger_balance']" /></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted">Selisih</dt>
                                <dd class="mt-1 font-semibold {{ $row['is_consistent'] ? '' : 'text-red-700' }}">
                                    <x-quantity :value="$row['difference']" />
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-3 border-t border-stone-100 pt-3">
                            <a href="{{ route('inventory.show', $row['stock_item']) }}" class="inline-flex min-h-10 items-center rounded-xl px-3 text-sm font-semibold text-ink transition hover:bg-sage">
                                Periksa item
                            </a>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </div>
@endsection
