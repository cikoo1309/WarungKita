@props(['variant' => 'info'])

@php
    $classes = match ($variant) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'error' => 'border-red-200 bg-red-50 text-red-900',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        default => 'border-stone-200 bg-lavender text-stone-800',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-2xl border px-4 py-3 text-sm {$classes}"]) }} role="alert">
    {{ $slot }}
</div>
