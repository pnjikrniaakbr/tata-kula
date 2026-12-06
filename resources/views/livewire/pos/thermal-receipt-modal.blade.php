@php
    $order = $this->order;
    $business = config('tatakula.business');
    $quantity = static fn (string $value): string => rtrim(rtrim($value, '0'), '.');
@endphp

<div
    x-data="{
        width: {{ $this->defaultWidth() }},
        storageKey: 'tatakula.receiptWidth',
        init() {
            try {
                const saved = parseInt(window.localStorage.getItem(this.storageKey), 10);
                if (saved === 58 || saved === 80) { this.width = saved; }
            } catch (e) {}
        },
        setWidth(value) {
            this.width = value;
            try { window.localStorage.setItem(this.storageKey, String(value)); } catch (e) {}
        },
    }"
    x-on:receipt-ready.window="setTimeout(() => window.print(), 200)"
>
    @if ($order)
        <div
            class="receipt-overlay fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/80 backdrop-blur-sm p-4 sm:p-6"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('Struk transaksi') }}"
            x-on:keydown.escape.window="$wire.close()"
            data-test="receipt-modal"
        >
            <div class="receipt-panel relative z-10 my-auto w-[95vw] sm:w-full max-w-md max-h-[85vh] overflow-y-auto space-y-4 rounded-3xl border border-white/15 bg-[#111114] p-5 sm:p-7 shadow-[0_25px_70px_rgba(0,0,0,0.95)]">
                <div class="flex items-center justify-between border-b border-white/10 pb-3">
                    <div>
                        <h3 class="text-lg font-bold text-white">{{ __('Pratinjau Struk') }}</h3>
                        <p class="text-xs text-zinc-400">{{ __('Simulasi cetak thermal printer') }}</p>
                    </div>
                    <button
                        type="button"
                        class="btn-close-modal inline-flex size-9 cursor-pointer items-center justify-center rounded-xl border border-rose-500/45 bg-rose-500/15 text-rose-400 transition-all duration-200 hover:bg-rose-500 hover:text-white"
                        wire:click="close"
                        aria-label="{{ __('Tutup') }}"
                    >
                        ✕
                    </button>
                </div>

                {{-- Toggle Lebar Kertas Struk --}}
                <div class="grid grid-cols-2 gap-2" role="group" aria-label="{{ __('Lebar kertas') }}">
                    @foreach ([58, 80] as $option)
                        <button
                            type="button"
                            wire:key="receipt-width-{{ $option }}"
                            x-on:click="setWidth({{ $option }})"
                            x-bind:class="width === {{ $option }}
                                ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35'
                                : 'border border-white/10 bg-zinc-900/60 text-white/80 hover:bg-white/10 hover:text-white font-medium'"
                            class="min-h-11 cursor-pointer rounded-xl border text-sm transition-all"
                            data-test="receipt-width-{{ $option }}"
                        >
                            {{ $option }} mm
                        </button>
                    @endforeach
                </div>

                {{-- Kertas Struk Thermal Fisik (Terisolasi dari palet gelap) --}}
                <div class="overflow-x-auto rounded-2xl border border-white/10 bg-black/40 p-4">
                    <div
                        id="thermal-receipt"
                        class="mx-auto max-w-[340px] select-text rounded-sm border border-zinc-200 bg-white p-6 font-mono text-xs sm:text-sm text-zinc-950 shadow-2xl"
                        x-bind:style="'--receipt-width:' + width + 'mm; width:' + width + 'mm'"
                        data-test="thermal-receipt"
                        data-default-width="{{ $this->defaultWidth() }}"
                    >
                        {{-- Kop Warung --}}
                        <div class="border-y border-dashed border-zinc-300 py-2 text-center text-zinc-950">
                            <p class="text-sm font-bold uppercase tracking-wider text-zinc-950">{{ $business['name'] }}</p>
                            @if (filled($business['address']))
                                <p class="text-[11px] leading-tight text-zinc-800">{{ $business['address'] }}</p>
                            @endif
                            @if (filled($business['phone']))
                                <p class="text-[11px] text-zinc-800">{{ __('Telp') }}: {{ $business['phone'] }}</p>
                            @endif
                        </div>

                        {{-- Metadata Transaksi --}}
                        <div class="space-y-1 border-b border-dashed border-zinc-300 py-2 text-[11px] sm:text-xs text-zinc-950">
                            <div class="flex justify-between">
                                <span class="text-zinc-700">{{ __('No. Transaksi') }}:</span>
                                <span class="font-bold text-zinc-950" data-test="receipt-invoice">#{{ $order->invoice_number }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-zinc-700">{{ __('Tanggal') }}:</span>
                                <span class="font-medium text-zinc-950">{{ $order->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-zinc-700">{{ __('Kasir') }}:</span>
                                <span class="font-medium text-zinc-950">{{ $order->cashier->name }}</span>
                            </div>
                        </div>

                        {{-- Daftar Menu --}}
                        <div class="space-y-1.5 border-b border-dashed border-zinc-300 py-2 text-zinc-950" data-test="receipt-items">
                            @foreach ($order->items as $item)
                                <div wire:key="receipt-item-{{ $item->id }}" class="text-[11px] sm:text-xs leading-snug">
                                    <div class="flex justify-between gap-2 font-medium text-zinc-950">
                                        <span class="truncate">{{ $quantity($item->quantity) }}x {{ $item->menu->name }}</span>
                                        <x-money :amount="$item->subtotal_price" prefix="" class="shrink-0 text-zinc-950" />
                                    </div>
                                    @if (filled($item->notes))
                                        <p class="pl-3 text-[10px] italic text-zinc-600">* {{ $item->notes }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        {{-- Subtotal & Diskon --}}
                        <div class="space-y-1 border-b border-dashed border-zinc-300 py-2 text-[11px] sm:text-xs text-zinc-950">
                            <div class="flex justify-between text-zinc-800">
                                <span>{{ __('Subtotal') }}</span>
                                <x-money :amount="$order->subtotal" prefix="" class="text-zinc-950" />
                            </div>
                            <div class="flex justify-between text-zinc-800">
                                <span>{{ __('Diskon') }}</span>
                                <x-money :amount="$order->discount_amount" prefix="" class="text-zinc-950" />
                            </div>
                        </div>

                        {{-- Total Akhir & Pembayaran --}}
                        <div class="space-y-1 border-b border-dashed border-zinc-300 py-2 text-xs sm:text-sm font-bold text-zinc-950">
                            <div class="flex justify-between text-zinc-950">
                                <span>{{ __('TOTAL AKHIR') }}</span>
                                <span data-test="receipt-total" class="text-zinc-950"><x-money :amount="$order->final_amount" class="text-zinc-950" /></span>
                            </div>
                            <div class="flex justify-between font-medium text-zinc-800 text-[11px] sm:text-xs">
                                <span>{{ mb_strtoupper($order->payment_method->label()) }}</span>
                                <span data-test="receipt-paid" class="text-zinc-950"><x-money :amount="$order->amount_paid" class="text-zinc-950" /></span>
                            </div>
                            @if ($order->payment_method === \App\Enums\PaymentMethod::CASH)
                                <div class="flex justify-between font-medium text-zinc-800 text-[11px] sm:text-xs">
                                    <span>{{ __('KEMBALIAN') }}</span>
                                    <span data-test="receipt-change" class="text-zinc-950"><x-money :amount="$order->change_due" class="text-zinc-950" /></span>
                                </div>
                            @endif
                        </div>

                        {{-- Footer Struk --}}
                        <div class="pt-3 text-center text-[10px] sm:text-[11px] text-zinc-600">
                            <p>{{ $business['receipt_footer'] }}</p>
                            <p class="mt-1 text-[9px] text-zinc-400">--- {{ __('TataKula POS') }} ---</p>
                        </div>
                    </div>
                </div>

                {{-- Tombol Aksi Modal --}}
                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button
                        type="button"
                        class="min-h-11 cursor-pointer rounded-xl border border-white/10 bg-white/5 font-semibold text-zinc-200 transition hover:bg-white/10 hover:text-white"
                        wire:click="close"
                    >
                        {{ __('Tutup') }}
                    </button>
                    <button
                        type="button"
                        class="min-h-11 cursor-pointer rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 font-bold text-white shadow-[0_0_20px_rgba(245,158,11,0.35)] transition-all hover:from-amber-400 hover:to-amber-500 active:scale-95"
                        x-on:click="window.print()"
                        data-test="receipt-print"
                    >
                        {{ __('Cetak Struk') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
