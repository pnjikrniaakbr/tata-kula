@props(['size' => 'md', 'type' => 'button'])

@php
    $sizeClasses = match ($size) {
        'sm' => 'px-3.5 py-2 text-xs',
        'lg' => 'min-h-12 w-full px-4 text-base',
        default => 'w-full py-2.5 text-sm',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->class([
        'inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-amber-300/30 bg-gradient-to-r from-amber-500 to-orange-600 font-semibold text-white shadow-[0_8px_24px_-4px_rgba(245,158,11,0.45)] transition-all duration-200 hover:from-amber-400 hover:to-orange-500',
        'disabled:cursor-not-allowed disabled:border-white/10 disabled:bg-zinc-800 disabled:bg-none disabled:text-zinc-400 disabled:shadow-none',
        $sizeClasses,
    ]) }}
>
    {{ $slot }}
</button>
