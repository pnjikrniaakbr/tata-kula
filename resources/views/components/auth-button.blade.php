<button
    {{ $attributes->merge(['type' => 'submit', 'class' => 'w-full transform cursor-pointer rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 py-3.5 font-bold text-zinc-950 shadow-[0_0_25px_rgba(245,158,11,0.35)] transition-all hover:from-amber-400 hover:to-amber-500 focus:ring-2 focus:ring-amber-300/60 focus:outline-hidden active:scale-95']) }}
>
    {{ $slot }}
</button>
