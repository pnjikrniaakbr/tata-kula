@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-1 text-center">
    <h1 class="text-xl font-bold text-white">{{ $title }}</h1>
    <p class="text-sm text-zinc-300">{{ $description }}</p>
</div>
