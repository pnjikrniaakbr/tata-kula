<section class="mx-auto w-full max-w-6xl space-y-6 p-4 lg:p-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Bahan Baku Dapur') }}</flux:heading>
            <flux:subheading>{{ __('Kelola inventaris bahan mentah, rasio konversi satuan, dan riwayat harga beli.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="create" data-test="material-create">
            {{ __('Tambah Bahan') }}
        </flux:button>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="flex-1">
            <div class="relative flex w-full items-center">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-zinc-400">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
                </span>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Cari nama atau kode bahan (mis. MAT-AYM-01)...') }}"
                    class="h-11 w-full rounded-2xl border border-white/15 bg-white/[0.04] pl-11 pr-4 text-sm leading-none text-white placeholder-zinc-400 focus:border-amber-500 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none focus:ring-0"
                    data-test="material-search"
                >
            </div>
        </div>

        <div class="w-full sm:w-56">
            @php
                $catOptions = ['' => __('Semua Kategori')];
                foreach ($this->categories as $c) {
                    $catOptions[$c->value] = $c->label();
                }
            @endphp
            <x-glass-select
                wire:model.live="categoryFilter"
                :options="$catOptions"
                placeholder="{{ __('Semua Kategori') }}"
                data-test="material-filter-category"
            />
        </div>
    </div>

    <div class="hidden md:block w-full overflow-x-auto rounded-2xl border border-white/15 bg-zinc-950/60 shadow-xl backdrop-blur-xl">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Kode') }}</flux:table.column>
                <flux:table.column>{{ __('Nama Bahan') }}</flux:table.column>
                <flux:table.column>{{ __('Kategori') }}</flux:table.column>
                <flux:table.column align="center">{{ __('Stok Fisik') }}</flux:table.column>
                <flux:table.column>{{ __('Min. Stok') }}</flux:table.column>
                <flux:table.column>{{ __('Harga Beli') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Aksi') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->materials as $item)
                    <flux:table.row :key="$item->id" wire:key="mat-{{ $item->id }}">
                        <flux:table.cell>
                            <span class="font-mono text-xs font-semibold uppercase text-zinc-400">
                                {{ $item->code }}
                            </span>
                        </flux:table.cell>

                        <flux:table.cell variant="strong">
                            <div>
                                <span class="font-medium text-zinc-100">{{ $item->name }}</span>
                                <div class="text-xs font-normal text-zinc-300">
                                    1 {{ $item->purchase_unit }} = {{ number_format((float) $item->conversion_factor, 0, ',', '.') }} {{ $item->standard_unit }}
                                    @if ($item->unitConversions->isNotEmpty())
                                        <span class="ms-1 text-zinc-400">
                                            ({{ $item->unitConversions->count() }} konversi khusus)
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            <flux:badge size="sm" color="zinc">
                                {{ $item->category->label() }}
                            </flux:badge>
                        </flux:table.cell>

                        <flux:table.cell>
                            <div class="flex flex-col items-center justify-center gap-1 text-center">
                                <div>
                                    <span class="font-mono font-semibold tabular-nums text-zinc-100">
                                        {{ number_format((float) $item->current_stock, 0, ',', '.') }}
                                    </span>
                                    <span class="text-xs text-zinc-300">{{ $item->standard_unit }}</span>
                                </div>
                                <flux:badge size="sm" :color="$item->stockStatusColor()">
                                    {{ $item->stockStatusLabel() }}
                                </flux:badge>
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            <span class="font-mono tabular-nums text-zinc-400">
                                {{ number_format((float) $item->min_stock, 0, ',', '.') }}
                            </span>
                            <span class="text-xs text-zinc-300">{{ $item->standard_unit }}</span>
                        </flux:table.cell>

                        <flux:table.cell>
                            <div class="flex items-baseline gap-1">
                                <x-money :amount="$item->current_purchase_price" />
                                <span class="text-xs text-zinc-300">/ {{ $item->purchase_unit }}</span>
                            </div>
                        </flux:table.cell>

                        <flux:table.cell align="end">
                            <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                <button type="button" wire:click="viewLogs({{ $item->id }})" class="inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-semibold transition border-sky-500/35 bg-sky-500/15 text-sky-300 hover:bg-sky-500/25" data-test="material-logs-{{ $item->id }}">
                                    <flux:icon name="clock" variant="micro" />
                                    {{ __('Riwayat') }}
                                </button>
                                <button type="button" wire:click="edit({{ $item->id }})" class="inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-semibold transition border-amber-500/35 bg-amber-500/15 text-amber-300 hover:bg-amber-500/25" data-test="material-edit-{{ $item->id }}">
                                    <flux:icon name="pencil-square" variant="micro" />
                                    {{ __('Ubah') }}
                                </button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="py-8 text-center text-zinc-300">
                            {{ __('Tidak ada bahan baku yang cocok dengan pencarian.') }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Mobile Card List (< 768px) -->
    <div class="block md:hidden space-y-3" data-test="material-mobile-list">
        @forelse ($this->materials as $item)
            <div wire:key="mat-mobile-{{ $item->id }}" class="liquid-card p-4 space-y-3">
                <div class="flex items-start justify-between gap-2 border-b border-white/10 pb-2.5">
                    <div>
                        <span class="font-mono text-xs font-semibold uppercase text-zinc-400">{{ $item->code }}</span>
                        <h3 class="text-sm font-semibold text-zinc-100 mt-0.5">{{ $item->name }}</h3>
                        <div class="text-xs text-zinc-400">
                            1 {{ $item->purchase_unit }} = {{ number_format((float) $item->conversion_factor, 0, ',', '.') }} {{ $item->standard_unit }}
                            @if ($item->unitConversions->isNotEmpty())
                                <span>({{ $item->unitConversions->count() }} konversi khusus)</span>
                            @endif
                        </div>
                    </div>
                    <flux:badge size="sm" color="zinc">
                        {{ $item->category->label() }}
                    </flux:badge>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div class="flex flex-col items-center justify-center rounded-xl border border-white/10 bg-white/5 p-2.5 text-center">
                        <span class="block text-zinc-400">{{ __('Stok Fisik') }}</span>
                        <div class="mt-0.5 font-mono text-sm font-bold text-zinc-100">
                            {{ number_format((float) $item->current_stock, 0, ',', '.') }} <span class="font-normal text-xs text-zinc-400">{{ $item->standard_unit }}</span>
                        </div>
                        <div class="mt-1 flex items-center justify-center">
                            <flux:badge size="sm" :color="$item->stockStatusColor()">
                                {{ $item->stockStatusLabel() }}
                            </flux:badge>
                        </div>
                    </div>

                    <div class="flex flex-col items-center justify-center rounded-xl border border-white/10 bg-white/5 p-2.5 text-center">
                        <span class="block text-zinc-400">{{ __('Min. Stok & Harga') }}</span>
                        <div class="mt-0.5 font-mono text-xs text-zinc-300">
                            Min: {{ number_format((float) $item->min_stock, 0, ',', '.') }} {{ $item->standard_unit }}
                        </div>
                        <div class="mt-1 font-mono text-xs font-bold text-amber-400">
                            <x-money :amount="$item->current_purchase_price" /> <span class="font-normal text-[10px] text-zinc-400">/ {{ $item->purchase_unit }}</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-white/10 pt-2.5">
                    <button type="button" wire:click="viewLogs({{ $item->id }})" class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-sky-500/35 bg-sky-500/15 px-3 py-2 text-xs font-semibold text-sky-300 transition hover:bg-sky-500/25" data-test="material-logs-mobile-{{ $item->id }}">
                        <flux:icon name="clock" variant="micro" />
                        {{ __('Riwayat') }}
                    </button>
                    <button type="button" wire:click="edit({{ $item->id }})" class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-amber-500/35 bg-amber-500/15 px-3 py-2 text-xs font-semibold text-amber-300 transition hover:bg-amber-500/25" data-test="material-edit-mobile-{{ $item->id }}">
                        <flux:icon name="pencil-square" variant="micro" />
                        {{ __('Ubah') }}
                    </button>
                </div>
            </div>
        @empty
            <div class="liquid-card p-6 text-center text-xs text-zinc-300">
                {{ __('Tidak ada bahan baku yang cocok dengan pencarian.') }}
            </div>
        @endforelse
    </div>

    {{-- Modal Tambah / Ubah Bahan --}}
    <flux:modal name="material-form" class="w-[95vw] sm:w-full max-w-2xl max-h-[85vh] overflow-y-auto !rounded-3xl !border-white/15 !bg-[#111114] !p-5 sm:!p-7 shadow-2xl">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">
                {{ $editingId ? __('Ubah Bahan Baku') : __('Tambah Bahan Baku') }}
            </flux:heading>

            {{-- Baris 1: identitas --}}
            <div class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2">
                <flux:input
                    wire:model="code"
                    :label="__('Kode Bahan')"
                    placeholder="MAT-AYM-01"
                    required
                    data-test="material-code"
                />

                <flux:input
                    wire:model="name"
                    :label="__('Nama Bahan')"
                    placeholder="Daging Ayam Ras Segar"
                    required
                    data-test="material-name"
                />
            </div>

            {{-- Baris 2: kategori dan harga --}}
            <div class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2">
                @php
                    $modalCatOptions = [];
                    foreach ($this->categories as $c) {
                        $modalCatOptions[$c->value] = $c->label();
                    }
                @endphp
                <x-glass-select
                    wire:model="category"
                    :options="$modalCatOptions"
                    :label="__('Kategori')"
                    placeholder="{{ __('Pilih Kategori...') }}"
                />

                <flux:input
                    wire:model="current_purchase_price"
                    :label="__('Harga Beli Terkini per Satuan Beli')"
                    type="number"
                    step="0.01"
                    required
                    data-test="material-price"
                />
            </div>

            {{-- Baris 3: satuan --}}
            <div class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2">
                <flux:input
                    wire:model="standard_unit"
                    :label="__('Satuan Resep Dapur')"
                    placeholder="gram / ml / butir"
                    required
                />

                <flux:input
                    wire:model="purchase_unit"
                    :label="__('Satuan Nota Belanja')"
                    placeholder="kg / liter / peti"
                    required
                />
            </div>

            {{-- Baris 4: konversi dan stok --}}
            <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-3">
                <div>
                    <flux:input
                        wire:model="conversion_factor"
                        :label="__('Faktor Konversi Satuan')"
                        type="number"
                        step="0.0001"
                        required
                    />
                    <p class="mt-1 text-[11px] text-zinc-400">{{ __('1 Satuan Beli = n Satuan Resep') }}</p>
                </div>

                @if ($editingId)
                    <div>
                        <flux:input
                            wire:model="source_note"
                            :label="__('Catatan Asal / Toko')"
                            placeholder="Pasar Induk Cibitung"
                        />
                        <p class="mt-1 text-[11px] text-zinc-400">{{ __('Diisi bila harga beli berubah') }}</p>
                    </div>
                @else
                    <div>
                        <flux:input
                            wire:model="current_stock"
                            :label="__('Stok Awal Fisik Dapur')"
                            type="number"
                            step="0.01"
                        />
                        <p class="mt-1 text-[11px] text-zinc-400">{{ __('Dalam satuan resep dapur') }}</p>
                    </div>
                @endif

                <div>
                    <flux:input
                        wire:model="min_stock"
                        :label="__('Minimum Stok')"
                        type="number"
                        step="0.01"
                        required
                    />
                    <p class="mt-1 text-[11px] text-zinc-400">{{ __('Ambang batas peringatan stok menipis') }}</p>
                </div>
            </div>

            {{-- Kelola Baris Dinamis Konversi Khusus --}}
            <div class="mt-2 space-y-3 rounded-2xl border border-white/[0.12] bg-white/[0.03] p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <flux:heading size="sm">{{ __('Konversi Satuan Tambahan') }}</flux:heading>
                        <flux:subheading>{{ __('Satuan non-metrik alternatif selain satuan beli (misal 1 peti = 160 butir).') }}</flux:subheading>
                    </div>

                    <button
                        type="button"
                        wire:click="addConversionRow"
                        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border border-amber-500/45 bg-amber-500/15 px-3.5 py-2 text-xs font-semibold whitespace-nowrap text-amber-300 transition hover:bg-amber-500/25 hover:text-white"
                        data-test="add-conversion-row"
                    >
                        <flux:icon name="plus" variant="micro" />
                        {{ __('Tambah Satuan') }}
                    </button>
                </div>

                @if (! empty($conversions))
                    <div class="space-y-2">
                        @foreach ($conversions as $index => $conv)
                            <div class="flex items-center gap-2" wire:key="conv-{{ $index }}">
                                <div class="w-1/3">
                                    <flux:input
                                        wire:model="conversions.{{ $index }}.from_unit"
                                        placeholder="Satuan asal (peti)"
                                        required
                                    />
                                </div>
                                <span class="text-xs text-zinc-300">=</span>
                                <div class="w-1/3">
                                    <flux:input
                                        wire:model="conversions.{{ $index }}.conversion_multiplier"
                                        type="number"
                                        step="0.0001"
                                        placeholder="160.0000"
                                        required
                                    />
                                </div>
                                <span class="text-xs text-zinc-300">{{ $standard_unit ?: 'satuan resep' }}</span>

                                <button
                                    type="button"
                                    wire:click="removeConversionRow({{ $index }})"
                                    title="{{ __('Hapus baris') }}"
                                    aria-label="{{ __('Hapus baris konversi satuan') }}"
                                    class="inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rose-500/40 bg-rose-500/15 text-rose-400 transition-all duration-200 hover:bg-rose-500 hover:text-white"
                                >
                                    <flux:icon name="trash" variant="micro" />
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <flux:modal.close>
                    <button
                        type="button"
                        class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200"
                    >
                        {{ __('Batal') }}
                    </button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit" data-test="material-save">
                    {{ __('Simpan') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal Riwayat Log Harga --}}
    <flux:modal name="price-logs-modal" class="w-[95vw] sm:w-full max-w-2xl max-h-[85vh] overflow-y-auto">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">{{ __('Riwayat Fluktuasi Harga Beli') }}</flux:heading>
                @if ($this->viewingMaterial)
                    <flux:subheading>
                        {{ $this->viewingMaterial->name }} ({{ $this->viewingMaterial->code }}) &bull; per {{ $this->viewingMaterial->purchase_unit }}
                    </flux:subheading>
                @endif
            </div>

            @php($trend = $this->priceTrend)
            @if ($trend['summary'] !== null)
                @php($summary = $trend['summary'])
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4" data-test="price-trend-summary">
                    <div class="rounded-lg border p-3 border-white/10">
                        <div class="text-xs text-zinc-300">{{ __('Harga Awal') }}</div>
                        <x-money :amount="$summary['first_price']" />
                    </div>
                    <div class="rounded-lg border p-3 border-white/10">
                        <div class="text-xs text-zinc-300">{{ __('Harga Terkini') }}</div>
                        <x-money :amount="$summary['latest_price']" class="font-semibold" />
                    </div>
                    <div class="rounded-lg border p-3 border-white/10">
                        <div class="text-xs text-zinc-300">{{ __('Terendah / Tertinggi') }}</div>
                        <div class="text-sm"><x-money :amount="$summary['lowest_price']" /> / <x-money :amount="$summary['highest_price']" /></div>
                    </div>
                    <div class="rounded-lg border p-3 border-white/10">
                        <div class="text-xs text-zinc-300">{{ __('Perubahan Total') }}</div>
                        @if ($summary['overall_change_percent'] === null)
                            <span class="font-mono tabular-nums text-zinc-300">—</span>
                        @else
                            <span @class([
                                'font-mono font-semibold tabular-nums',
                                'text-rose-400' => $summary['overall_direction'] === 'up',
                                'text-emerald-400' => $summary['overall_direction'] === 'down',
                                'text-zinc-300' => $summary['overall_direction'] === 'flat',
                            ]) data-test="price-trend-overall">
                                {{ $summary['overall_direction'] === 'up' ? '▲' : ($summary['overall_direction'] === 'down' ? '▼' : '') }}
                                {{ number_format((float) $summary['overall_change_percent'], 2, ',', '.') }}%
                            </span>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto rounded-lg border border-white/10">
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>{{ __('Waktu') }}</flux:table.column>
                            <flux:table.column>{{ __('Harga Lama') }}</flux:table.column>
                            <flux:table.column>{{ __('Harga Baru') }}</flux:table.column>
                            <flux:table.column>{{ __('Selisih') }}</flux:table.column>
                            <flux:table.column>{{ __('Toko / Catatan') }}</flux:table.column>
                            <flux:table.column>{{ __('Pencatat') }}</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($trend['entries'] as $entry)
                                @php($log = $entry['log'])
                                <flux:table.row :key="$log->id" wire:key="log-{{ $log->id }}">
                                    <flux:table.cell>
                                        <span class="font-mono text-xs text-zinc-400">
                                            {{ $log->recorded_at->format('d/m/Y H:i') }}
                                        </span>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <x-money :amount="$log->old_price" />
                                    </flux:table.cell>
                                    <flux:table.cell variant="strong">
                                        <x-money :amount="$log->new_price" />
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        @if ($entry['change_percent'] === null)
                                            <span class="font-mono text-xs tabular-nums text-zinc-300">—</span>
                                        @else
                                            <span @class([
                                                'font-mono text-xs font-semibold tabular-nums',
                                                'text-rose-400' => $entry['direction'] === 'up',
                                                'text-emerald-400' => $entry['direction'] === 'down',
                                                'text-zinc-300' => $entry['direction'] === 'flat',
                                            ]) data-test="price-change-{{ $log->id }}">
                                                {{ $entry['direction'] === 'up' ? '▲' : ($entry['direction'] === 'down' ? '▼' : '') }}
                                                {{ number_format((float) $entry['change_percent'], 2, ',', '.') }}%
                                            </span>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <span class="text-xs text-zinc-400">
                                            {{ $log->source_note ?? '-' }}
                                        </span>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <span class="text-xs text-zinc-400">
                                            {{ $log->recordedBy->name }}
                                        </span>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </div>
            @else
                <div class="py-8 text-center text-zinc-300">
                    {{ __('Belum ada riwayat perubahan harga untuk bahan baku ini.') }}
                </div>
            @endif

            <div class="flex justify-end pt-2">
                <flux:modal.close>
                    <button type="button" class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white transition-all duration-200">{{ __('Tutup') }}</button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>
</section>
