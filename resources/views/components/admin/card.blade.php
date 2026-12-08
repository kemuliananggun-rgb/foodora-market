@props([
    'padded' => true,
])

<div {{ $attributes->merge(['class' => 'bg-white border border-[#E7E5E4] rounded-[6px]' . ($padded ? ' p-4' : '')]) }}>
    {{ $slot }}
</div>
