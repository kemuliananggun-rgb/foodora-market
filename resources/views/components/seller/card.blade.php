@props([
    'padded' => true,
])

<div {{ $attributes->merge(['class' => 'bg-white border border-[#E7E5E4] rounded-[16px] shadow-[0_6px_24px_rgba(11,25,48,0.05)]' . ($padded ? ' p-6' : '')]) }}>
    {{ $slot }}
</div>
