<section class="mx-auto w-full max-w-7xl space-y-6 p-4 lg:p-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a
                href="{{ route('menus.index') }}"
                wire:navigate
                aria-label="{{ __('Kembali ke Katalog Menu') }}"
                title="{{ __('Kembali ke Katalog Menu') }}"
                class="inline-flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-amber-500/45 bg-amber-500/15 text-amber-300 shadow-[0_4px_14px_rgba(245,158,11,0.18)] transition-all duration-200 hover:bg-amber-500 hover:text-white"
                data-test="back-to-menus"
            >
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7" /></svg>
            </a>
            <div>
                <flux:heading size="xl" level="1">
                    {{ $editingId ? __('Ubah Formula Resep: :name', ['name' => $name]) : __('Buat Menu & Formula Resep') }}
                </flux:heading>
                <flux:subheading>
                    {{ __('Susun gramatur bahan baku dapur dan kalkulasi HPP serta margin laba secara seketika.') }}
                </flux:subheading>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <flux:button
                variant="primary"
                wire:click="save"
                wire:loading.attr="disabled"
                data-test="btn-save-recipe-top"
            >
                <span wire:loading.remove wire:target="save">{{ $editingId ? __('Simpan Perubahan') : __('Simpan Menu') }}</span>
                <span wire:loading wire:target="save">{{ __('Menyimpan...') }}</span>
            </flux:button>
        </div>
    </div>

    <form wire:submit="save">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-10">
            {{-- KOLOM KIRI (70%): FORM INFORMASI & BAHAN BAKU --}}
            <div class="space-y-6 lg:col-span-7">
                {{-- Kartu 1: Informasi Menu & Foto --}}
                <div class="liquid-card p-5">
                    <flux:heading size="lg" class="mb-4">{{ __('Informasi Menu') }}</flux:heading>

                    <div class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <flux:input
                                    wire:model="code"
                                    :label="__('Kode Menu')"
                                    placeholder="MNU-AYM-01"
                                    required
                                    data-test="menu-code"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <flux:input
                                    wire:model="name"
                                    :label="__('Nama Menu')"
                                    placeholder="Ayam Goreng Lengkuas"
                                    required
                                    data-test="menu-name"
                                />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                @php
                                    $bCatOptions = [];
                                    foreach ($this->categories as $c) {
                                        $bCatOptions[$c->value] = $c->label();
                                    }
                                @endphp
                                <x-glass-select
                                    wire:model="category"
                                    :options="$bCatOptions"
                                    :label="__('Kategori')"
                                    placeholder="{{ __('Pilih Kategori...') }}"
                                    data-test="menu-category"
                                />
                            </div>

                            <div class="flex items-center gap-3 pt-6">
                                <flux:switch wire:model="is_active" :label="__('Menu Aktif (Dapat Dipesan di Kasir)')" data-test="menu-is-active" />
                            </div>
                        </div>

                        <div>
                            <flux:textarea
                                wire:model="description"
                                :label="__('Deskripsi Menu (Opsional)')"
                                rows="2"
                                placeholder="Deskripsi ringkas sajian, porsi, atau catatan khusus..."
                            />
                        </div>

                        {{-- Foto Menu --}}
                        <div class="border-t border-white/10 pt-4">
                            <x-camera-image-upload
                                wire-model="photo"
                                :existing-url="$existing_image_url"
                                placeholder-icon="menu"
                                helper-text="{{ __('Format JPEG, PNG, atau WebP (Maks. 5 MB).') }}"
                            />
                        </div>
                    </div>
                </div>

                {{-- Kartu 2: Komposisi Bahan Baku (70%) --}}
                <div class="liquid-card p-5">
                    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <flux:heading size="lg">{{ __('Komposisi Bahan Baku (Formula Resep)') }}</flux:heading>
                            <flux:subheading>{{ __('Tentukan takaran bahan yang dibutuhkan per satu porsi menu.') }}</flux:subheading>
                        </div>

                        <button
                            type="button"
                            wire:click="addRow"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-amber-500/45 bg-amber-500/15 px-3.5 py-2 text-xs font-semibold text-amber-300 transition-all duration-200 hover:bg-amber-500 hover:text-white"
                            data-test="btn-add-ingredient"
                        >
                            <flux:icon name="plus" variant="micro" />
                            {{ __('Tambah Baris Bahan') }}
                        </button>
                    </div>

                    @error('items')
                        <div class="mb-3 rounded-lg p-2 text-xs bg-rose-950 text-rose-300">
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="overflow-x-auto rounded-2xl border border-white/15 bg-zinc-950/60 shadow-xl backdrop-blur-xl">
                        <table class="w-full min-w-[600px] border-collapse text-sm text-zinc-200" data-test="recipe-items-table">
                            <thead class="bg-white/[0.06]">
                                <tr>
                                    <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase ">{{ __('Bahan Baku') }}</th>
                                    <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase w-40">{{ __('Takaran Resep') }}</th>
                                    <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase w-36">{{ __('Harga Beli') }}</th>
                                    <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase w-36">{{ __('Subtotal HPP') }}</th>
                                    <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase w-12"><span class="sr-only">{{ __('Aksi') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $index => $row)
                                    @php
                                        $line = $this->preview['lines'][$index] ?? null;
                                    @endphp
                                    <tr wire:key="recipe-row-{{ $index }}" class="transition-colors hover:bg-white/[0.03]">
                                        <td class="w-56 max-w-56 min-w-0 border border-white/10 px-3.5 py-3 text-center align-middle">
                                            @php
                                                $matOptions = ['' => __('-- Pilih Bahan --')];
                                                foreach ($this->availableMaterials as $material) {
                                                    $matOptions[$material->id] = $material->name . ' (' . $material->code . ')';
                                                }
                                            @endphp
                                            <x-glass-select
                                                wire:model.live="items.{{ $index }}.raw_material_id"
                                                :options="$matOptions"
                                                placeholder="{{ __('-- Pilih Bahan --') }}"
                                                data-test="ingredient-select-{{ $index }}"
                                            />
                                            @error("items.{$index}.raw_material_id")
                                                <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                                            @enderror
                                        </td>

                                        <td class="border border-white/10 px-3.5 py-3 text-center align-middle">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <flux:input
                                                    type="number"
                                                    step="0.0001"
                                                    min="0.0001"
                                                    wire:model.live.debounce.300ms="items.{{ $index }}.quantity_needed"
                                                    class="w-24"
                                                    data-test="ingredient-qty-{{ $index }}"
                                                />
                                                <span class="text-xs text-zinc-300 whitespace-nowrap">
                                                    {{ $line['standard_unit'] ?? 'satuan' }}
                                                </span>
                                            </div>
                                            @error("items.{$index}.quantity_needed")
                                                <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                                            @enderror
                                        </td>

                                        <td class="border border-white/10 px-3.5 py-3 text-center align-middle">
                                            @if ($line)
                                                <div class="text-xs">
                                                    <x-money :amount="$line['unit_price']" />
                                                    <span class="block text-zinc-400">/ {{ $line['purchase_unit'] }}</span>
                                                </div>
                                            @else
                                                <span class="text-xs text-zinc-400">-</span>
                                            @endif
                                        </td>

                                        <td class="border border-white/10 px-3.5 py-3 text-center align-middle">
                                            @if ($line)
                                                <div class="font-mono text-sm font-semibold tabular-nums text-zinc-100">
                                                    <x-money :amount="$line['subtotal']" />
                                                </div>
                                            @else
                                                <span class="text-xs text-zinc-400">-</span>
                                            @endif
                                        </td>

                                        <td class="border border-white/10 px-3.5 py-3 text-center align-middle text-center">
                                            <button
                                                type="button"
                                                wire:click="removeRow({{ $index }})"
                                                title="{{ __('Hapus baris') }}"
                                                aria-label="{{ __('Hapus Baris') }}"
                                                class="inline-flex size-9 cursor-pointer items-center justify-center rounded-xl border border-rose-500/40 bg-rose-500/15 text-rose-400 transition-all duration-200 hover:bg-rose-500 hover:text-white"
                                                data-test="btn-remove-row-{{ $index }}"
                                            >
                                                <flux:icon name="trash" variant="micro" />
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="border border-white/10 px-3.5 py-6 text-center text-zinc-400">
                                            {{ __('Belum ada bahan baku. Klik tombol "Tambah Baris Bahan" di atas.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN (30%): KALKULATOR HPP & MARGIN LIVE (DESIGN §3.2) --}}
            <div class="space-y-6 lg:col-span-3">
                <div class="sticky top-6 liquid-card p-5" data-test="hpp-calculator-panel">
                    <flux:heading size="lg" class="mb-4 text-amber-500">
                        {{ __('Kalkulator HPP & Margin') }}
                    </flux:heading>

                    <div class="space-y-4">
                        <div>
                            <flux:input
                                type="number"
                                step="0.01"
                                wire:model.live.debounce.300ms="target_margin_percentage"
                                :label="__('Target Margin Laba (%)')"
                                class="text-right font-mono"
                                data-test="calc-target-margin"
                            />
                        </div>

                        <div>
                            <flux:input
                                type="number"
                                step="0.01"
                                wire:model.live.debounce.300ms="overhead_percentage"
                                :label="__('Biaya Overhead (%)')"
                                class="text-right font-mono"
                                data-test="calc-overhead"
                            />
                        </div>

                        <div>
                            <flux:input
                                type="number"
                                step="100"
                                wire:model.live.debounce.300ms="selling_price"
                                :label="__('Harga Jual Saat Ini (Rp)')"
                                class="text-right font-mono font-semibold"
                                data-test="calc-selling-price"
                            />
                        </div>

                        <div class="border-t pt-4 border-white/10">
                            <dl class="space-y-2.5 text-sm">
                                <div class="flex justify-between">
                                    <dt class="text-zinc-300">{{ __('Total Bahan Baku:') }}</dt>
                                    <dd class="font-mono font-medium tabular-nums text-zinc-200">
                                        <x-money :amount="$this->preview['material_cost']" />
                                    </dd>
                                </div>

                                <div class="flex justify-between">
                                    <dt class="text-zinc-300">
                                        {{ __('Overhead (:pct%):', ['pct' => number_format((float) $overhead_percentage, 1)]) }}
                                    </dt>
                                    <dd class="font-mono font-medium tabular-nums text-zinc-200">
                                        <x-money :amount="$this->preview['overhead_amount']" />
                                    </dd>
                                </div>

                                <div class="flex items-baseline justify-between border-t border-dashed pt-2 text-base font-bold border-white/10">
                                    <dt class="text-zinc-100">{{ __('TOTAL HPP:') }}</dt>
                                    <dd class="font-mono text-lg tabular-nums text-zinc-100" data-test="calc-total-hpp">
                                        <x-money :amount="$this->preview['hpp']" />
                                    </dd>
                                </div>

                                <div class="border-t pt-3 border-white/10">
                                    <dt class="mb-1 text-xs text-zinc-300">{{ __('Margin Laba Kotor:') }}</dt>
                                    <dd class="flex items-center justify-between">
                                        <span class="font-mono text-lg font-bold tabular-nums text-zinc-100" data-test="calc-margin-percentage">
                                            {{ $this->preview['margin'] }}%
                                        </span>
                                        <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-semibold {{ $this->preview['status']->badgeClasses() }}" data-test="calc-margin-status">
                                            {{ $this->preview['status']->label() }}
                                        </span>
                                    </dd>
                                </div>

                                <div class="flex items-baseline justify-between border-t pt-3 border-white/10">
                                    <dt class="text-xs text-zinc-300">{{ __('Rekomendasi Jual:') }}</dt>
                                    <dd class="font-mono font-semibold tabular-nums text-emerald-400" data-test="calc-recommended-price">
                                        <x-money :amount="$this->preview['recommended_price']" />
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div class="pt-2">
                            <flux:button
                                type="submit"
                                variant="primary"
                                class="w-full"
                                wire:loading.attr="disabled"
                                data-test="btn-save-recipe-bottom"
                            >
                                <span wire:loading.remove wire:target="save">{{ __('SIMPAN PERUBAHAN FORMULA') }}</span>
                                <span wire:loading wire:target="save">{{ __('Menyimpan...') }}</span>
                            </flux:button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</section>
