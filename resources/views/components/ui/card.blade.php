@props([
    'padded' => true,
    'selected' => false,
])

@php
    $classes = $selected
        ? 'bg-[#EAF0F8] border-2 border-[#0B1930] rounded-[12px]'
        : 'bg-white border border-[#E7E5E4] rounded-[12px]';

    if ($padded) {
        $classes .= ' p-5';
    }
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</div>
