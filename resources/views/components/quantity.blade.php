@props(['value', 'unit' => null])

@php
    $formatted = rtrim(rtrim(number_format((float) $value, 4, ',', '.'), '0'), ',');
    $formatted = $formatted === '' ? '0' : $formatted;
@endphp

<span {{ $attributes }}>{{ $formatted }}@if ($unit) {{ $unit }}@endif</span>
