@props([
    'label' => null,
    'name' => null,
    'error' => null,
    'hint' => null,
])

<div class="space-y-1.5">
    @if ($label)
        <label @if($name) for="{{ $name }}" @endif class="block text-xs font-semibold text-[#1F2937]">
            {{ $label }}
        </label>
    @endif

    {{ $slot }}

    @if ($hint)
        <p class="text-xs text-[#57534E]">{{ $hint }}</p>
    @endif

    @if ($name && $errors->has($name))
        <p class="text-xs font-medium text-[#991B1B]">{{ $errors->first($name) }}</p>
    @elseif ($error)
        <p class="text-xs font-medium text-[#991B1B]">{{ $error }}</p>
    @endif
</div>
