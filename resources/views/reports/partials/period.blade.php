@php
    $presets = [
        'today' => 'Hari ini',
        'yesterday' => 'Kemarin',
        '7days' => '7 hari',
        'this_month' => 'Bulan ini',
        'last_month' => 'Bulan lalu',
    ];
@endphp

<div class="space-y-3">
    <div class="flex flex-wrap gap-2">
        @foreach ($presets as $key => $label)
            <a
                href="{{ route($action, ['period' => $key]) }}"
                class="inline-flex min-h-9 items-center rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset transition {{ $preset === $key ? 'bg-ink text-white ring-ink' : 'bg-white text-muted ring-stone-200 hover:bg-sage hover:text-ink' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route($action) }}" class="flex flex-wrap items-end gap-2">
        <label class="text-xs font-semibold text-muted">
            Dari
            <input type="date" name="from" value="{{ $from }}" class="mt-1 block min-h-10 rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
        </label>
        <label class="text-xs font-semibold text-muted">
            Sampai
            <input type="date" name="to" value="{{ $to }}" class="mt-1 block min-h-10 rounded-xl border border-stone-200 bg-white px-3 text-sm text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10">
        </label>
        <x-secondary-button type="submit" class="min-h-10">Terapkan</x-secondary-button>
    </form>
</div>
