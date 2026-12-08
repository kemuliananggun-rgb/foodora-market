@props(['slug' => ''])

@php
    $normalized = strtolower((string) $slug);
@endphp

@if (str_contains($normalized, 'minuman'))
    <svg {{ $attributes->merge(['class' => 'w-5 h-5']) }} fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10l-1 12H8L7 8zM5 8h14M10 4l2 4m4-5l-2 5"/>
    </svg>
@elseif (str_contains($normalized, 'snack') || str_contains($normalized, 'camilan'))
    <svg {{ $attributes->merge(['class' => 'w-5 h-5']) }} fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9h12l-1.5 11h-9L6 9zM8 9a4 4 0 018 0"/>
    </svg>
@elseif (str_contains($normalized, 'sembako'))
    <svg {{ $attributes->merge(['class' => 'w-5 h-5']) }} fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 13H5L6 7zM9 7V5a3 3 0 016 0v2"/>
    </svg>
@elseif (str_contains($normalized, 'paket'))
    <svg {{ $attributes->merge(['class' => 'w-5 h-5']) }} fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9-4 9 4v10l-9 4-9-4V7zM3 7l9 5 9-5M12 12v9"/>
    </svg>
@elseif (str_contains($normalized, 'roti') || str_contains($normalized, 'pastry'))
    <svg {{ $attributes->merge(['class' => 'w-5 h-5']) }} fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 15a4 4 0 014-4h8a4 4 0 014 4v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM7 11a5 5 0 0110 0"/>
    </svg>
@elseif (str_contains($normalized, 'frozen'))
    <svg {{ $attributes->merge(['class' => 'w-5 h-5']) }} fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v20M4.93 4.93l14.14 14.14M19.07 4.93L4.93 19.07"/>
    </svg>
@else
    <svg {{ $attributes->merge(['class' => 'w-5 h-5']) }} fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7a3 3 0 003 3h2a3 3 0 003-3V2M7 2v20M21 2c-4 0-6 4-6 8v3h6M21 2v20"/>
    </svg>
@endif
