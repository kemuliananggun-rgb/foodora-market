@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-[6px] font-semibold transition duration-150 focus:outline-none focus:ring-2 focus:ring-[#34547C]/30 disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap';

    $variants = [
        'primary' => 'bg-[#0B1930] text-white hover:bg-[#34547C] border border-transparent',
        'secondary' => 'bg-white text-[#0B1930] border-[1.5px] border-[#0B1930] hover:bg-[#EAF0F8]',
        'outline' => 'bg-white text-[#1F2937] border border-[#E7E5E4] hover:bg-[#F5F7FA] hover:border-[#A8A29E]',
        'danger' => 'bg-[#FEE2E2] text-[#991B1B] border border-transparent hover:bg-red-200',
        'success' => 'bg-[#DCFCE7] text-[#166534] border border-transparent hover:bg-green-200',
    ];

    $sizes = [
        'sm' => 'min-h-[38px] px-3 text-xs',
        'md' => 'min-h-[40px] px-4 text-xs',
        'lg' => 'min-h-[44px] px-5 text-sm',
    ];

    $classes = trim($base . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
