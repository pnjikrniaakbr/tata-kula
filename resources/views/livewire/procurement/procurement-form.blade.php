<section
    class="mx-auto w-full max-w-5xl space-y-6 p-4 lg:p-8"
    x-data="{
        rows: @entangle('items'),
        num(v) { const n = parseFloat(String(v).replace(',', '.')); return isNaN(n) ? 0 : n; },
        subtotal(r) { return Math.round(this.num(r.quantity) * this.num(r.unit_price) * 100) / 100; },
        get total() { return this.rows.reduce((s, r) => s + this.subtotal(r), 0); },
        rp(v) { return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(v); },
    }"
>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Catat Belanja Dapur') }}</flux:heading>
            <flux:subheading>{{ __('Input nota belanja pasar. Stok bertambah dan HPP menu terdampak dihitung ulang otomatis.') }}</flux:subheading>
        </div>
        <a href="{{ route('procurements.index') }}" wire:navigate class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-amber-500/45 bg-amber-500/15 px-3.5 py-2 text-xs font-semibold text-amber-300 shadow-[0_4px_14px_rgba(245,158,11,0.18)] transition-all duration-200 hover:bg-amber-500 hover:text-white sm:text-sm" data-test="back-to-procurements">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7" /></svg>
            {{ __('Riwayat Belanja') }}
        </a>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="space-y-4 liquid-card p-4 lg:p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <flux:input type="date" wire:model="purchase_date" :label="__('Tanggal Belanja')" required data-test="procurement-date" />
                <flux:input wire:model.blur="supplier_name" :label="__('Toko / Pemasok')" :placeholder="__('Mis. Lapak Ayam Berkah')" required data-test="procurement-supplier" />
            </div>

            <flux:textarea wire:model.blur="notes" :label="__('Catatan')" rows="2" data-test="procurement-notes" />

            <div>
                <flux:label>{{ __('Foto Nota Belanja') }}</flux:label>
                <div class="mt-2">
                    <x-camera-image-upload
                        wire-model="receipt"
                        placeholder-icon="receipt"
                        helper-text="{{ __('Format JPEG, PNG, atau WebP (Maks. 5 MB).') }}"
                    />
                </div>
            </div>
        </div>

        <div class="space-y-4 liquid-card p-4 lg:p-6">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">{{ __('Rincian Bahan Belanja') }}</flux:heading>
                <button
                    type="button"
                    wire:click="addRow"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-amber-500/45 bg-amber-500/15 px-3.5 py-2 text-xs font-semibold text-amber-300 transition-all duration-200 hover:bg-amber-500 hover:text-white"
                    data-test="procurement-add-row"
                >
                    <flux:icon name="plus" variant="micro" />
                    {{ __('Tambah Baris') }}
                </button>
            </div>

            @error('items') <p class="text-sm text-rose-400" data-test="error-items">{{ $message }}</p> @enderror

            <div class="space-y-4">
                @foreach ($items as $index => $row)
                    @php
                        $selected = $row['raw_material_id'] !== null && $row['raw_material_id'] !== ''
                            ? $this->materials->firstWhere('id', (int) $row['raw_material_id'])
                            : null;
                        $line = $this->lines[$index] ?? null;
                    @endphp
                    <div wire:key="proc-row-{{ $index }}" class="space-y-2 rounded-lg border p-3 border-white/10">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-start">
                            <div class="sm:col-span-4">
                                @php
                                    $pMatOpts = ['' => __('Pilih bahan...')];
                                    foreach ($this->materials as $mat) {
                                        $pMatOpts[$mat->id] = $mat->code . ' — ' . $mat->name;
                                    }
                                @endphp
                                <x-glass-select
                                    wire:model.live="items.{{ $index }}.raw_material_id"
                                    :options="$pMatOpts"
                                    :label="__('Bahan Baku')"
                                    placeholder="{{ __('Pilih bahan...') }}"
                                    data-test="procurement-material-{{ $index }}"
                                />
                                @error("items.{$index}.raw_material_id") <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <flux:input type="number" step="0.01" min="0" wire:model.live.debounce.300ms="items.{{ $index }}.quantity" :label="__('Jumlah')" class="font-mono tabular-nums" data-test="procurement-qty-{{ $index }}" />
                                @error("items.{$index}.quantity") <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                @php
                                    $pUnitOpts = [];
                                    if ($selected) {
                                        foreach ($this->unitOptions($selected) as $u) {
                                            $pUnitOpts[$u] = $u;
                                        }
                                    } else {
                                        $pUnitOpts[''] = '—';
                                    }
                                @endphp
                                <x-glass-select
                                    wire:model.live="items.{{ $index }}.unit"
                                    :options="$pUnitOpts"
                                    :label="__('Satuan')"
                                    placeholder="—"
                                    data-test="procurement-unit-{{ $index }}"
                                />
                            </div>

                            <div class="sm:col-span-3">
                                <flux:input type="number" step="0.01" min="0" wire:model.live.debounce.300ms="items.{{ $index }}.unit_price" :label="__('Harga Satuan (Rp)')" class="font-mono tabular-nums" data-test="procurement-price-{{ $index }}" />
                                @error("items.{$index}.unit_price") <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <div class="flex justify-end sm:col-span-1 sm:pt-7">
                                <button
                                    type="button"
                                    wire:click="removeRow({{ $index }})"
                                    title="{{ __('Hapus baris') }}"
                                    aria-label="{{ __('Hapus baris') }}"
                                    class="inline-flex size-9 cursor-pointer items-center justify-center rounded-xl border border-rose-500/40 bg-rose-500/15 text-rose-400 transition-all duration-200 hover:bg-rose-500 hover:text-white"
                                >
                                    <flux:icon name="trash" variant="micro" />
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <div>
                                @if ($line && $line['price_changed'])
                                    <span class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium {{ $line['direction'] === 'up' ? 'bg-rose-950 text-rose-200' : 'bg-emerald-950 text-emerald-200' }}" data-test="price-change-{{ $index }}">
                                        <flux:icon :name="$line['direction'] === 'up' ? 'arrow-trending-up' : 'arrow-trending-down'" class="size-4" />
                                        {{ $line['direction'] === 'up' ? __('Harga naik') : __('Harga turun') }}:
                                        <span class="font-mono tabular-nums">Rp {{ number_format((float) $line['old_price'], 0, ',', '.') }} → Rp {{ number_format((float) $line['new_price'], 0, ',', '.') }}</span>
                                        / {{ $selected?->purchase_unit }}
                                        @if ($line['impacted_menus'] > 0)
                                            · {{ __('HPP :n menu diperbarui otomatis', ['n' => $line['impacted_menus']]) }}
                                        @endif
                                    </span>
                                @endif
                            </div>
                            <div class="font-mono font-semibold tabular-nums text-zinc-100">
                                {{ __('Subtotal') }}:
                                <span x-text="rp(subtotal(rows[{{ $index }}] ?? {quantity: 0, unit_price: 0}))">Rp {{ number_format((float) ($line['subtotal'] ?? 0), 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex items-center justify-between border-t pt-4 border-white/10">
                <span class="text-sm font-medium text-zinc-300">{{ __('Total Belanja') }}</span>
                <span class="font-mono text-2xl font-extrabold tabular-nums text-emerald-400" data-test="procurement-total" x-text="rp(total)">
                    Rp {{ number_format((float) $this->total, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('procurements.index') }}" wire:navigate class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200">{{ __('Batal') }}</a>
            <flux:button type="submit" variant="primary" class="!bg-amber-600 hover:!bg-amber-700" data-test="procurement-submit">
                {{ __('Simpan Belanja') }}
            </flux:button>
        </div>
    </form>
</section>
