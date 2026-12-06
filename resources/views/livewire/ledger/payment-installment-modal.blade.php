<div>
    <flux:modal name="payment-installment-modal" class="w-[95vw] sm:w-full max-w-lg max-h-[85vh] overflow-y-auto">
        <form wire:submit="savePayment" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Terima Pembayaran / Lunasi') }}</flux:heading>
                <flux:subheading>{{ __('Bayar sebagian (cicilan) atau lunasi seluruh sisa tagihan.') }}</flux:subheading>
            </div>

            @if ($selectedCustomer)
                <div class="rounded-lg border p-3 text-xs border-white/10 bg-white/5 space-y-1">
                    <div class="flex justify-between">
                        <span class="text-zinc-300">{{ __('Pelanggan:') }}</span>
                        <span class="font-semibold text-zinc-200">
                            {{ $selectedCustomer->name }} ({{ $selectedCustomer->company_name ?: 'Perorangan' }})
                        </span>
                    </div>
                    <div class="flex items-center justify-between rounded-lg border border-rose-500/30 bg-rose-500/10 p-3">
                        <span class="text-sm text-zinc-200">{{ __('Total sisa tagihan') }}</span>
                        <span class="font-mono text-xl font-bold tabular-nums text-rose-300" data-test="payment-balance">
                            <x-money :amount="$selectedCustomer->current_balance" />
                        </span>
                    </div>
                    @if ($selectedCatering)
                        <div class="flex justify-between pt-1 border-t border-white/10">
                            <span class="text-zinc-300">{{ __('Alokasi Tagihan:') }}</span>
                            <span class="font-mono font-bold text-amber-400">
                                {{ $selectedCatering->order->invoice_number }} (Sisa: <x-money :amount="$selectedCatering->remaining_balance" />)
                            </span>
                        </div>
                    @else
                        <div class="text-xs text-zinc-400 italic">
                            {{ __('Alokasi pembayaran akan diterapkan secara FIFO (pesanan paling awal jatuh tempo).') }}
                        </div>
                    @endif
                </div>
            @endif

            @if ($selectedCustomer)
                <button
                    type="button"
                    wire:click="payInFull"
                    class="inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-emerald-500/45 bg-emerald-500/15 px-3.5 py-2 text-xs font-semibold text-emerald-300 transition hover:bg-emerald-500 hover:text-white focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                    data-test="pay-in-full-btn"
                >
                    {{ __('Lunasi Semua') }} (<x-money :amount="$selectedCatering?->remaining_balance ?? $selectedCustomer->current_balance" />)
                </button>
            @endif

            <flux:input
                wire:model="amount"
                :label="__('Nominal Pembayaran (Rp)')"
                type="number"
                min="1"
                required
                autocomplete="off"
                data-test="payment-amount-input"
            />

            <x-glass-select
                wire:model="paymentMethod"
                :options="[
                    'CASH' => __('Tunai'),
                    'TRANSFER' => __('Transfer Bank'),
                    'QRIS' => __('QRIS'),
                ]"
                :label="__('Metode Pembayaran')"
                placeholder="{{ __('Pilih Metode...') }}"
            />

            <div>
                <flux:input
                    wire:model="proof"
                    :label="__('Unggah Bukti Transfer / Resi (Opsional)')"
                    type="file"
                    accept="image/*"
                />
                @if ($proof)
                    <div class="mt-2 flex items-center gap-2">
                        <img src="{{ $proof->temporaryUrl() }}" alt="Preview Bukti" class="h-16 w-16 rounded object-cover border border-white/10" />
                        <span class="text-xs text-zinc-300">{{ __('Preview bukti transfer') }}</span>
                    </div>
                @endif
            </div>

            <flux:textarea wire:model="notes" :label="__('Catatan Pembayaran')" rows="2" placeholder="{{ __('Nomor rekening pengirim, bank, catatan...') }}" />

            <div class="flex justify-end gap-2 pt-4 border-t border-white/10">
                <flux:modal.close>
                    <button type="button" class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200">{{ __('Batal') }}</button>
                </flux:modal.close>
                <x-primary-button size="sm" type="submit" data-test="payment-submit-btn">
                    {{ __('Simpan Pembayaran') }}
                </x-primary-button>
            </div>
        </form>
    </flux:modal>
</div>
