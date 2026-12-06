<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'TataKula') : config('app.name', 'TataKula') }}
</title>

<link rel="icon" type="image/svg+xml" href="https://res.cloudinary.com/aeweoxuv/image/upload/v1794684602/image_1.svg">
<link rel="shortcut icon" type="image/svg+xml" href="https://res.cloudinary.com/aeweoxuv/image/upload/v1794684602/image_1.svg">
<link rel="apple-touch-icon" href="https://res.cloudinary.com/aeweoxuv/image/upload/v1794684602/image_1.svg">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
