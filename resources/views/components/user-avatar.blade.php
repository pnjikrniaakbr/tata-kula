@props([
    'user',
    'size' => 'size-10',
])

<img
    src="{{ $user->avatar_url }}"
    alt="{{ $user->name }}"
    loading="lazy"
    {{ $attributes->class(['shrink-0 rounded-full object-cover ring-2 ring-amber-500/30', $size]) }}
>
