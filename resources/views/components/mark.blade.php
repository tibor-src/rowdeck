@props([
    'label' => 'Rowdeck',
    'size' => 24,
])

@php
    $allowed = [16, 20, 24, 28];
    $pixels = in_array((int) $size, $allowed, true) ? (int) $size : 24;
@endphp

<svg {{ $attributes->except(['width', 'height'])->merge(['class' => 'rd-mark']) }} width="{{ $pixels }}" height="{{ $pixels }}" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ $label }}" data-rowdeck-mark data-rd-mark-px="{{ $pixels }}">
    <rect width="32" height="32" rx="8" fill="#18181B"/>
    <rect x="6" y="7.5" width="4" height="4" rx="1.2" fill="#71717A"/>
    <rect x="11.5" y="7.5" width="14.5" height="4" rx="2" fill="#71717A"/>
    <rect x="6" y="14" width="4" height="4" rx="1.2" fill="#0EA5E9"/>
    <rect x="11.5" y="14" width="14.5" height="4" rx="2" fill="#0EA5E9"/>
    <rect x="6" y="20.5" width="4" height="4" rx="1.2" fill="#71717A"/>
    <rect x="11.5" y="20.5" width="14.5" height="4" rx="2" fill="#71717A"/>
</svg>
