@props([
    'options' => [],
    'placeholder' => 'Pilih opsi...',
    'label' => null,
])

@php
    /*
     * Normalisasi opsi: terima ['value' => 'Label'] atau [['value' => ..., 'label' => ...]].
     * Nilai selalu dijadikan string agar cocok dengan nilai wire:model dari Livewire.
     */
    $normalized = [];

    foreach ($options as $key => $option) {
        if (is_array($option) && array_key_exists('value', $option)) {
            $normalized[] = ['value' => (string) $option['value'], 'label' => (string) ($option['label'] ?? $option['value'])];
        } else {
            $normalized[] = ['value' => (string) $key, 'label' => (string) $option];
        }
    }

    $modelAttribute = $attributes->whereStartsWith('wire:model');
    $passthrough = $attributes->whereDoesntStartWith('wire:model');
@endphp

<div
    x-data="{
        open: false,
        value: '',
        options: @js($normalized),
        placeholder: @js($placeholder),
        panelStyle: '',
        get selectedLabel() {
            const found = this.options.find((option) => option.value === String(this.value ?? ''));

            return found ? found.label : '';
        },
        place() {
            const trigger = this.$refs.trigger;

            if (! trigger) {
                return;
            }

            const rect = trigger.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            const openUp = spaceBelow < 240 && rect.top > spaceBelow;

            this.panelStyle = openUp
                ? `left: ${rect.left}px; width: ${rect.width}px; bottom: ${window.innerHeight - rect.top + 8}px;`
                : `left: ${rect.left}px; width: ${rect.width}px; top: ${rect.bottom + 8}px;`;
        },
        toggle() {
            this.open = ! this.open;

            if (this.open) {
                this.$nextTick(() => this.place());
            }
        },
        choose(optionValue) {
            this.value = optionValue;
            this.open = false;
        },
    }"
    x-modelable="value"
    {{ $modelAttribute }}
    @keydown.escape.stop="open = false"
    @click.outside="open = false"
    @scroll.window="open && place()"
    @resize.window="open && place()"
    {{ $passthrough->only(['class'])->merge(['class' => 'relative w-full']) }}
>
    @if ($label)
        <label class="mb-2 block text-sm leading-tight font-medium text-zinc-200">{{ $label }}</label>
    @endif

    <button
        type="button"
        x-ref="trigger"
        @click="toggle()"
        aria-haspopup="listbox"
        x-bind:aria-expanded="open"
        class="inline-flex h-11 w-full cursor-pointer items-center justify-between gap-2.5 rounded-2xl border border-white/15 bg-white/[0.04] px-4 text-sm text-white transition hover:bg-white/[0.08] focus:border-amber-500 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
        {{ $passthrough->except(['class'])->only(['data-test', 'id', 'aria-label']) }}
    >
        <span class="truncate" x-bind:class="selectedLabel === '' ? 'text-zinc-400' : ''" x-text="selectedLabel === '' ? placeholder : selectedLabel"></span>
        <svg class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
    </button>

    {{-- Panel di-teleport ke <body> agar tidak terpotong overflow tabel/kartu. --}}
    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            x-transition.opacity.duration.150ms
            x-bind:style="panelStyle"
            role="listbox"
            class="fixed z-[9999] max-h-60 overflow-y-auto rounded-2xl border border-white/15 bg-[#121215] p-1.5 shadow-[0_22px_55px_rgba(0,0,0,0.95)]"
        >
            <template x-for="option in options" :key="option.value">
                <button
                    type="button"
                    role="option"
                    x-bind:aria-selected="String(value ?? '') === option.value"
                    @click="choose(option.value)"
                    x-bind:class="String(value ?? '') === option.value
                        ? 'bg-amber-500/15 text-amber-300 font-semibold'
                        : 'text-zinc-200 hover:bg-white/[0.08] hover:text-white'"
                    class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-sm transition"
                >
                    <span class="truncate" x-text="option.label"></span>
                    <svg x-show="String(value ?? '') === option.value" class="size-4 shrink-0 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
                </button>
            </template>
        </div>
    </template>
</div>
