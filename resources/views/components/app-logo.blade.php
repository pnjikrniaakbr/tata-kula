@props([
    'sidebar' => false,
])

@if ($sidebar)
    <a {{ $attributes->class('flex min-w-0 flex-1 items-center') }} data-test="app-logo">
        <img
            src="https://res.cloudinary.com/aeweoxuv/image/upload/v1794684603/image_2.svg"
            alt="TataKula"
            class="h-9 w-auto object-contain object-left mix-blend-lighten select-none"
        />
    </a>
@else
    <a {{ $attributes->class('me-4 flex items-center') }} data-test="app-logo">
        <img
            src="https://res.cloudinary.com/aeweoxuv/image/upload/v1794684603/image_2.svg"
            alt="TataKula"
            class="h-9 w-auto object-contain object-left mix-blend-lighten select-none"
        />
    </a>
@endif
