<section class="mx-auto w-full max-w-6xl space-y-6 p-4 lg:p-8">
    @if (session('notify'))
        <div x-data x-init="$dispatch('notify', { type: 'success', message: @js(session('notify')) })"></div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Riwayat Belanja Dapur') }}</flux:heading>
            <flux:subheading>{{ __('Arsip nota belanja pasar, rincian bahan, dan foto nota.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" icon="plus" :href="route('procurements.create')" wire:navigate data-test="procurement-create">
            {{ __('Catat Belanja') }}
        </flux:button>
    </div>

        <div class="relative flex w-full items-center">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-zinc-400">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
        </span>
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="{{ __('Cari nomor dokumen atau toko...') }}"
            class="h-11 w-full rounded-2xl border border-white/15 bg-white/[0.04] pl-11 pr-4 text-sm leading-none text-white placeholder-zinc-400 focus:border-amber-500 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none focus:ring-0"
            data-test="procurement-search"
        >
    </div>

    <div class="hidden md:block w-full overflow-x-auto rounded-2xl border border-white/15 bg-zinc-950/60 shadow-xl backdrop-blur-xl">
        <flux:table :paginate="$this->procurements->hasPages() ? $this->procurements : null">
            <flux:table.columns>
                <flux:table.column>{{ __('No. Dokumen') }}</flux:table.column>
                <flux:table.column>{{ __('Tanggal') }}</flux:table.column>
                <flux:table.column>{{ __('Toko / Pemasok') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Total') }}</flux:table.column>
                <flux:table.column>{{ __('Dicatat Oleh') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Aksi') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->procurements as $procurement)
                    <flux:table.row :key="$procurement->id" wire:key="prc-{{ $procurement->id }}">
                        <flux:table.cell>
                            <span class="font-mono text-xs font-semibold tabular-nums">{{ $procurement->invoice_code }}</span>
                        </flux:table.cell>
                        <flux:table.cell>
                            <span class="font-mono tabular-nums">{{ $procurement->purchase_date->format('d/m/Y') }}</span>
                        </flux:table.cell>
                        <flux:table.cell variant="strong">{{ $procurement->supplier_name }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <span class="font-mono font-semibold tabular-nums">Rp {{ number_format((float) $procurement->total_amount, 0, ',', '.') }}</span>
                        </flux:table.cell>
                        <flux:table.cell>{{ $procurement->recordedBy->name }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                <button type="button" wire:click="showDetail({{ $procurement->id }})" class="inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-semibold transition border-sky-500/35 bg-sky-500/15 text-sky-300 hover:bg-sky-500/25" data-test="procurement-detail-{{ $procurement->id }}">
                                    <flux:icon name="eye" variant="micro" />
                                    {{ __('Rincian') }}
                                </button>
                                @if ($procurement->receipt_image_url)
                                    <button type="button" wire:click="showReceipt(@js($procurement->receipt_image_url))" class="inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-semibold transition border-sky-500/35 bg-sky-500/15 text-sky-300 hover:bg-sky-500/25" data-test="procurement-receipt-{{ $procurement->id }}">
                                        <flux:icon name="photo" variant="micro" />
                                        {{ __('Nota') }}
                                    </button>
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="py-8 text-center text-zinc-300">
                            {{ __('Belum ada catatan belanja.') }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Mobile Card List (< 768px) -->
    <div class="block md:hidden space-y-3" data-test="procurement-mobile-list">
        @forelse ($this->procurements as $procurement)
            <div wire:key="prc-mobile-{{ $procurement->id }}" class="liquid-card p-4 space-y-3">
                <div class="flex items-start justify-between gap-2 border-b border-white/10 pb-2.5">
                    <div>
                        <span class="font-mono text-xs font-semibold tabular-nums text-amber-400">{{ $procurement->invoice_code }}</span>
                        <h3 class="text-sm font-semibold text-zinc-100 mt-0.5">{{ $procurement->supplier_name }}</h3>
                    </div>
                    <span class="font-mono text-xs text-zinc-400 tabular-nums">
                        {{ $procurement->purchase_date->format('d/m/Y') }}
                    </span>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <div>
                        <span class="text-zinc-400 block text-[11px]">{{ __('Dicatat Oleh') }}</span>
                        <span class="text-zinc-200 font-medium">{{ $procurement->recordedBy->name }}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-zinc-400 block text-[11px]">{{ __('Total Belanja') }}</span>
                        <span class="font-mono text-base font-bold text-emerald-400 tabular-nums">
                            Rp {{ number_format((float) $procurement->total_amount, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                <div class="grid {{ $procurement->receipt_image_url ? 'grid-cols-2' : 'grid-cols-1' }} gap-2 border-t border-white/10 pt-2.5">
                    <button type="button" wire:click="showDetail({{ $procurement->id }})" class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-sky-500/35 bg-sky-500/15 px-3 py-2 text-xs font-semibold text-sky-300 transition hover:bg-sky-500/25" data-test="procurement-detail-mobile-{{ $procurement->id }}">
                        <flux:icon name="eye" variant="micro" />
                        {{ __('Rincian Belanja') }}
                    </button>
                    @if ($procurement->receipt_image_url)
                        <button type="button" wire:click="showReceipt(@js($procurement->receipt_image_url))" class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-amber-500/35 bg-amber-500/15 px-3 py-2 text-xs font-semibold text-amber-300 transition hover:bg-amber-500/25" data-test="procurement-receipt-mobile-{{ $procurement->id }}">
                            <flux:icon name="photo" variant="micro" />
                            {{ __('Foto Nota') }}
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="liquid-card p-6 text-center text-xs text-zinc-300">
                {{ __('Belum ada catatan belanja.') }}
            </div>
        @endforelse

        @if ($this->procurements->hasPages())
            <div class="pt-2">
                {{ $this->procurements->links() }}
            </div>
        @endif
    </div>

    <flux:modal name="procurement-detail-modal" class="w-[95vw] sm:w-full max-w-2xl max-h-[85vh] overflow-y-auto">
        @if ($this->selectedProcurement)
            @php $selected = $this->selectedProcurement; @endphp
            <div class="space-y-4" data-test="procurement-detail-modal">
                <div>
                    <flux:heading size="lg"><span class="font-mono tabular-nums">{{ $selected->invoice_code }}</span></flux:heading>
                    <flux:subheading>{{ $selected->supplier_name }} · {{ $selected->purchase_date->format('d/m/Y') }}</flux:subheading>
                </div>
                @if ($selected->notes)
                    <p class="text-sm text-zinc-300">{{ $selected->notes }}</p>
                @endif
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('Bahan') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Jumlah') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Harga') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Subtotal') }}</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($selected->items as $item)
                            <flux:table.row wire:key="prc-item-{{ $item->id }}">
                                <flux:table.cell>{{ $item->rawMaterial->name }}</flux:table.cell>
                                <flux:table.cell align="end"><span class="font-mono tabular-nums">{{ rtrim(rtrim($item->quantity, '0'), '.') }} {{ $item->unit }}</span></flux:table.cell>
                                <flux:table.cell align="end"><span class="font-mono tabular-nums">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</span></flux:table.cell>
                                <flux:table.cell align="end"><span class="font-mono font-semibold tabular-nums">Rp {{ number_format((float) $item->subtotal_price, 0, ',', '.') }}</span></flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
                <div class="flex justify-between border-t pt-3 border-white/10">
                    <span class="font-medium">{{ __('Total') }}</span>
                    <span class="font-mono text-xl font-extrabold tabular-nums text-emerald-400">Rp {{ number_format((float) $selected->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        @endif
    </flux:modal>

    <flux:modal name="procurement-receipt-modal" class="w-[95vw] sm:w-full max-w-3xl max-h-[85vh] overflow-y-auto">
        @if ($previewReceiptUrl)
            <img src="{{ $previewReceiptUrl }}" alt="{{ __('Foto nota belanja') }}" class="max-h-[80vh] w-full rounded-lg object-contain" data-test="procurement-receipt-image">
        @endif
    </flux:modal>
</section>
