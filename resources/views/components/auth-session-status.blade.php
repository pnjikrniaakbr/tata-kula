@props([
    'status',
])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl border border-emerald-400/30 bg-emerald-500/10 px-3.5 py-2.5 text-sm font-medium text-emerald-300']) }}>
        {{ $status }}
    </div>
@endif
