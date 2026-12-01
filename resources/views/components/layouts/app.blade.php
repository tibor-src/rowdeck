<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? config('app.name', 'Rowdeck') }}</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <style>
            /* Size the mark even when Vite CSS does not load (packaged app with a leftover public/hot). */
            svg[data-rowdeck-mark] {
                display: inline-block;
                flex-shrink: 0;
                max-width: 2rem;
                max-height: 2rem;
                overflow: hidden;
                vertical-align: middle;
            }
            img[src*="icon.png"],
            img[src*="apple-touch-icon.png"] {
                max-width: 2rem;
                max-height: 2rem;
            }
        </style>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="h-full overflow-hidden bg-zinc-950 text-zinc-100 antialiased">
        {{ $slot }}
    </body>
</html>
