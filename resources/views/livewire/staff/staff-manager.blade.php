<section class="w-full space-y-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Manajemen Staf') }}</flux:heading>
            <flux:subheading>{{ __('Kelola akun, peran, dan akses karyawan warung.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="create" data-test="staff-create">
            {{ __('Tambah Staf') }}
        </flux:button>
    </div>

    <div class="hidden md:block w-full overflow-x-auto rounded-2xl border border-white/15 bg-zinc-950/60 shadow-xl backdrop-blur-xl">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nama') }}</flux:table.column>
                <flux:table.column>{{ __('Email') }}</flux:table.column>
                <flux:table.column>{{ __('Peran') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Aksi') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->staff as $member)
                    <flux:table.row :key="$member->id" wire:key="staff-{{ $member->id }}">
                        <flux:table.cell variant="strong">
                            <div class="flex items-center gap-3">
                                <x-user-avatar :user="$member" size="size-9" />
                                <span>
                                    {{ $member->name }}
                                    @if ($member->is(auth()->user()))
                                        <span class="ms-1 text-xs font-normal text-zinc-300">{{ __('(Anda)') }}</span>
                                    @endif
                                </span>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>{{ $member->email }}</flux:table.cell>
                        <flux:table.cell>{{ $member->role->label() }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$member->is_active ? 'emerald' : 'rose'">
                                {{ $member->is_active ? __('Aktif') : __('Nonaktif') }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                <button type="button" wire:click="edit({{ $member->id }})" class="inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-semibold transition border-amber-500/35 bg-amber-500/15 text-amber-300 hover:bg-amber-500/25" data-test="staff-edit-{{ $member->id }}">
                                    <flux:icon name="pencil-square" variant="micro" />
                                    {{ __('Ubah') }}
                                </button>

                                @unless ($member->is(auth()->user()))
                                    <button type="button" wire:click="startReset({{ $member->id }})" class="inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-semibold transition border-purple-500/35 bg-purple-500/15 text-purple-300 hover:bg-purple-500/25" data-test="staff-reset-{{ $member->id }}">
                                        <flux:icon name="key" variant="micro" />
                                        {{ __('Reset sandi') }}
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="toggleActive({{ $member->id }})"
                                        class="{{ $member->is_active ? 'inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-semibold transition border-rose-500/35 bg-rose-500/15 text-rose-300 hover:bg-rose-500/25' : 'inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-semibold transition border-emerald-500/35 bg-emerald-500/15 text-emerald-300 hover:bg-emerald-500/25' }}"
                                        data-test="staff-toggle-{{ $member->id }}"
                                    >
                                        {{ $member->is_active ? __('Nonaktifkan') : __('Aktifkan') }}
                                    </button>
                                @endunless
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Mobile Card List (< 768px) -->
    <div class="block md:hidden space-y-3" data-test="staff-mobile-list">
        @foreach ($this->staff as $member)
            <div wire:key="staff-mobile-{{ $member->id }}" class="liquid-card p-4 space-y-3">
                <div class="flex items-start justify-between gap-3 border-b border-white/10 pb-2.5">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-user-avatar :user="$member" size="size-10" />
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-zinc-100 truncate">
                                {{ $member->name }}
                                @if ($member->is(auth()->user()))
                                    <span class="text-xs text-amber-400 font-normal">{{ __('(Anda)') }}</span>
                                @endif
                            </h3>
                            <p class="text-xs text-zinc-400 truncate">{{ $member->email }}</p>
                        </div>
                    </div>
                    <flux:badge size="sm" :color="$member->is_active ? 'emerald' : 'rose'">
                        {{ $member->is_active ? __('Aktif') : __('Nonaktif') }}
                    </flux:badge>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <span class="text-zinc-400">{{ __('Peran Sistem:') }}</span>
                    <flux:badge size="sm" color="zinc">
                        {{ $member->role->label() }}
                    </flux:badge>
                </div>

                <div class="flex flex-wrap gap-2 border-t border-white/10 pt-2.5">
                    <button type="button" wire:click="edit({{ $member->id }})" class="flex-1 inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-amber-500/35 bg-amber-500/15 px-3 py-2 text-xs font-semibold text-amber-300 transition hover:bg-amber-500/25" data-test="staff-edit-mobile-{{ $member->id }}">
                        <flux:icon name="pencil-square" variant="micro" />
                        {{ __('Ubah') }}
                    </button>

                    @unless ($member->is(auth()->user()))
                        <button type="button" wire:click="startReset({{ $member->id }})" class="flex-1 inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-purple-500/35 bg-purple-500/15 px-3 py-2 text-xs font-semibold text-purple-300 transition hover:bg-purple-500/25" data-test="staff-reset-mobile-{{ $member->id }}">
                            <flux:icon name="key" variant="micro" />
                            {{ __('Reset Sandi') }}
                        </button>
                        <button
                            type="button"
                            wire:click="toggleActive({{ $member->id }})"
                            class="w-full inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-semibold transition {{ $member->is_active ? 'border-rose-500/35 bg-rose-500/15 text-rose-300 hover:bg-rose-500/25' : 'border-emerald-500/35 bg-emerald-500/15 text-emerald-300 hover:bg-emerald-500/25' }}"
                            data-test="staff-toggle-mobile-{{ $member->id }}"
                        >
                            {{ $member->is_active ? __('Nonaktifkan Akun') : __('Aktifkan Akun') }}
                        </button>
                    @endunless
                </div>
            </div>
        @endforeach
    </div>

    <flux:modal name="staff-form" class="w-[95vw] sm:w-full max-w-lg max-h-[85vh] overflow-y-auto">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg">{{ $editingId ? __('Ubah Staf') : __('Tambah Staf') }}</flux:heading>

            <flux:input wire:model="name" :label="__('Nama')" type="text" required autocomplete="off" />
            <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="off" />

            @if ($this->canManagePhotos)
                <div class="space-y-2" data-test="staff-photo-field">
                    <flux:label>{{ __('Foto Profil') }}</flux:label>
                    <div class="flex items-center gap-4">
                        <div class="relative size-16 shrink-0 overflow-hidden rounded-full border border-white/15 bg-zinc-900">
                            @if ($photo && $photo->isPreviewable())
                                <img src="{{ $photo->temporaryUrl() }}" alt="{{ __('Pratinjau Foto') }}" class="size-full object-cover" data-test="staff-photo-preview">
                            @elseif ($existingAvatarUrl)
                                <img src="{{ $existingAvatarUrl }}" alt="{{ __('Foto saat ini') }}" class="size-full object-cover">
                            @else
                                <div class="flex size-full items-center justify-center text-zinc-400">
                                    <flux:icon name="user" class="size-7" />
                                </div>
                            @endif

                            <div wire:loading wire:target="photo" class="absolute inset-0 flex items-center justify-center bg-black/60 text-[10px] text-white">
                                {{ __('Memuat...') }}
                            </div>
                        </div>

                        <div class="min-w-0 flex-1 space-y-1">
                            <input
                                type="file"
                                wire:model="photo"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-xs text-zinc-300 file:me-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-amber-500/15 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-amber-300 hover:file:bg-amber-500/25"
                                data-test="staff-photo-input"
                            >
                            <p class="text-xs text-zinc-400">{{ __('Format JPEG, PNG, atau WebP (Maks. 2 MB).') }}</p>
                            @error('photo') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            @endif

            @php
                $roleOpts = [];
                foreach ($this->roles as $r) {
                    $roleOpts[$r->value] = $r->label();
                }
            @endphp
            <x-glass-select
                wire:model="role"
                :options="$roleOpts"
                :label="__('Peran')"
                placeholder="{{ __('Pilih Peran...') }}"
            />

            @if ($editingId)
                <flux:switch wire:model="is_active" :label="__('Akun aktif')" />
                @error('is_active') <flux:text class="text-rose-400">{{ $message }}</flux:text> @enderror
            @else
                <flux:input wire:model="password" :label="__('Kata sandi')" type="password" viewable autocomplete="new-password" />
                <flux:input wire:model="password_confirmation" :label="__('Konfirmasi kata sandi')" type="password" viewable autocomplete="new-password" />
            @endif

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <button type="button" class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200">{{ __('Batal') }}</button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit" data-test="staff-save">{{ __('Simpan') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="staff-reset" class="w-[95vw] sm:w-full max-w-lg max-h-[85vh] overflow-y-auto">
        <form wire:submit="resetPassword" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Reset Kata Sandi') }}</flux:heading>
                <flux:subheading>{{ __('Seluruh sesi aktif staf ini akan diputus.') }}</flux:subheading>
            </div>

            <flux:input wire:model="password" :label="__('Kata sandi baru')" type="password" viewable autocomplete="new-password" />
            <flux:input wire:model="password_confirmation" :label="__('Konfirmasi kata sandi')" type="password" viewable autocomplete="new-password" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <button type="button" class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200">{{ __('Batal') }}</button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit" data-test="staff-reset-save">{{ __('Setel Ulang') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
