@props([
    'amount' => 0,
    'prefix' => 'Rp ',
])

@php
    $raw = is_numeric($amount) ? (string) $amount : '0';
    $rounded = (string) (new BcMath\Number($raw))->round(0, RoundingMode::HalfAwayFromZero);
    $negative = str_starts_with($rounded, '-');
    $digits = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', ltrim($rounded, '-'));
@endphp

<span {{ $attributes->merge(['class' => 'font-mono tabular-nums']) }}>{{ $negative ? '-' : '' }}{{ $prefix }}{{ $digits }}</span>
