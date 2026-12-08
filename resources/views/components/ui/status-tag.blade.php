@props([
    'tone' => 'neutral',
])

@php
    $tones = [
        'neutral' => 'bg-[#E3EAF3] text-[#0B1930]',
        'success' => 'bg-[#DCFCE7] text-[#166534]',
        'danger' => 'bg-[#FEE2E2] text-[#991B1B]',
        'navy' => 'bg-[#0B1930] text-white',
        'blue' => 'bg-[#34547C] text-white',
    ];

    $classes = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold leading-none whitespace-nowrap ' . ($tones[$tone] ?? $tones['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
