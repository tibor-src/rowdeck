@props([
    'label' => 'Rowdeck',
    'size' => 24,
])

@php
    $allowed = [16, 20, 24, 28];
    $pixels = in_array((int) $size, $allowed, true) ? (int) $size : 24;
    $gradientId = 'rd-r-'.$pixels;
@endphp

<svg {{ $attributes->except(['width', 'height'])->merge(['class' => 'rd-mark']) }} width="{{ $pixels }}" height="{{ $pixels }}" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ $label }}" data-rowdeck-mark data-rd-mark-px="{{ $pixels }}">
    <defs>
        <linearGradient id="{{ $gradientId }}" x1="253" y1="205" x2="816" y2="784" gradientUnits="userSpaceOnUse">
            <stop offset="0" stop-color="#FD3F03"/>
            <stop offset="1" stop-color="#FDA002"/>
        </linearGradient>
    </defs>
    {{-- Mark-only orange R (no charcoal tile). Geometry matches resources/brand/logo.svg. --}}
    <g transform="translate(2.39 2) scale(0.04836) translate(-253 -205)">
        <rect x="253" y="205" width="406" height="31" rx="15.5" fill="url(#{{ $gradientId }})"/>
        <rect x="253" y="257" width="464" height="30" rx="15" fill="url(#{{ $gradientId }})"/>
        <rect x="253" y="309" width="486" height="30" rx="15" fill="url(#{{ $gradientId }})"/>
        <rect x="253" y="361" width="489" height="30" rx="15" fill="url(#{{ $gradientId }})"/>
        <rect x="253" y="411" width="477" height="31" rx="15.5" fill="url(#{{ $gradientId }})"/>
        <rect x="253" y="463" width="440" height="32" rx="16" fill="url(#{{ $gradientId }})"/>
        <rect x="253" y="518" width="205" height="28" rx="14" fill="url(#{{ $gradientId }})"/>
        <rect x="485" y="518" width="156" height="28" rx="14" fill="url(#{{ $gradientId }})"/>
        <rect x="254" y="567" width="241" height="27" rx="13.5" fill="url(#{{ $gradientId }})"/>
        <rect x="521" y="567" width="157" height="27" rx="13.5" fill="url(#{{ $gradientId }})"/>
        <rect x="254" y="615" width="274" height="27" rx="13.5" fill="url(#{{ $gradientId }})"/>
        <rect x="555" y="615" width="159" height="27" rx="13.5" fill="url(#{{ $gradientId }})"/>
        <rect x="253" y="663" width="309" height="26" rx="13" fill="url(#{{ $gradientId }})"/>
        <rect x="589" y="663" width="159" height="26" rx="13" fill="url(#{{ $gradientId }})"/>
        <rect x="254" y="710" width="343" height="27" rx="13.5" fill="url(#{{ $gradientId }})"/>
        <rect x="623" y="710" width="162" height="27" rx="13.5" fill="url(#{{ $gradientId }})"/>
        <rect x="255" y="758" width="251" height="27" rx="13.5" fill="url(#{{ $gradientId }})"/>
        <rect x="658" y="758" width="158" height="27" rx="13.5" fill="url(#{{ $gradientId }})"/>
    </g>
</svg>
