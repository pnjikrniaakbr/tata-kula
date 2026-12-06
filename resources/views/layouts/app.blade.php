<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="flex-1 min-w-0 overflow-x-hidden !px-3 sm:!px-4 !py-3 sm:!py-3.5 lg:!px-5 lg:!py-4 2xl:!px-8 2xl:!py-6">
        <div class="animate-page-enter mx-auto w-full min-w-0 max-w-[1600px] text-zinc-100">
            {{ $slot }}
        </div>

        {{-- Overlay simpan: spinner saat commit berjalan, centang saat selesai. --}}
        <div
            x-data="{
                state: 'idle',
                title: 'Menyimpan data...',
                armed: false,
                timers: [],
                init() {
                    const clear = () => {
                        this.timers.forEach((id) => clearTimeout(id));
                        this.timers = [];
                    };

                    window.addEventListener('tatakula-saving', () => {
                        clear();
                        this.armed = true;
                        this.title = 'Menyimpan data...';
                        this.state = 'saving';
                        this.timers.push(setTimeout(() => this.close(), 15000));
                    });

                    window.addEventListener('tatakula-saved', (event) => {
                        if (! this.armed) {
                            return;
                        }

                        clear();
                        this.title = event.detail?.message ?? 'Berhasil Disimpan!';
                        this.state = 'success';
                        this.timers.push(setTimeout(() => this.close(), 850));
                    });

                    document.addEventListener('livewire:init', () => {
                        window.Livewire.hook('commit', ({ succeed, fail }) => {
                            succeed(() => {
                                // Validasi gagal: tidak ada `tatakula-saved` dalam 150 ms, tutup agar galat terlihat.
                                setTimeout(() => {
                                    if (this.state === 'saving') {
                                        this.close();
                                    }
                                }, 150);
                            });
                            fail(() => this.close());
                        });
                    });
                },
                close() {
                    this.timers.forEach((id) => clearTimeout(id));
                    this.timers = [];
                    this.armed = false;
                    this.state = 'idle';
                },
            }"
            x-show="state !== 'idle'"
            x-cloak
            x-transition.opacity.duration.200ms
            class="fixed inset-0 z-[80] flex items-center justify-center bg-black/75 p-4 backdrop-blur-md"
            role="status"
            aria-live="polite"
            data-test="save-feedback"
        >
            <div class="flex w-72 flex-col items-center rounded-3xl border border-white/15 bg-[#111114]/95 p-7 text-center shadow-2xl">
                <div class="relative flex size-16 items-center justify-center">
                    <div x-show="state === 'saving'" class="absolute inset-0" data-test="save-spinner">
                        <span class="absolute inset-0 rounded-full border-4 border-white/10"></span>
                        <span class="absolute inset-0 animate-spin rounded-full border-4 border-transparent border-t-amber-400 border-r-orange-500"></span>
                        <span class="login-spin-reverse absolute inset-2.5 rounded-full border-[3px] border-transparent border-b-orange-400/80"></span>
                    </div>

                    <div
                        x-show="state === 'success'"
                        x-cloak
                        x-transition.scale.origin.center.duration.300ms
                        class="flex size-16 items-center justify-center rounded-full border-2 border-emerald-400 bg-emerald-500/20 shadow-[0_0_30px_rgba(16,185,129,0.5)]"
                        data-test="save-success-icon"
                    >
                        <svg class="size-8 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path class="animate-draw-check" d="M5 12.5l4.5 4.5L19 7.5" />
                        </svg>
                    </div>
                </div>

                <p class="mt-5 text-base font-semibold text-white" x-text="title"></p>
            </div>
        </div>
    </flux:main>
</x-layouts::app.sidebar>
