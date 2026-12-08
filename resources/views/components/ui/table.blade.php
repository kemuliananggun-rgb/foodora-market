@props([
    'minWidth' => 'min-w-[680px]',
])

<div {{ $attributes->merge(['class' => 'w-full overflow-x-auto rounded-[12px] border border-[#E7E5E4] bg-white']) }}>
    <table class="w-full {{ $minWidth }} text-left text-sm text-[#1F2937]">
        {{ $slot }}
    </table>
</div>
