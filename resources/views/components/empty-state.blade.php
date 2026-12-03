@props(['title', 'description' => null])

<div {{ $attributes->merge(['class' => 'rounded-3xl border border-dashed border-stone-300 bg-white px-6 py-10 text-center']) }}>
    <h3 class="text-base font-semibold text-ink">{{ $title }}</h3>

    @if ($description)
        <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-muted">{{ $description }}</p>
    @endif

    @if (isset($slot) && trim((string) $slot) !== '')
        <div class="mt-5 flex justify-center">{{ $slot }}</div>
    @endif
</div>
