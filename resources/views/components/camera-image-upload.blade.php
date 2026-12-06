@props([
    'wireModel' => 'photo',
    'existingUrl' => null,
    'placeholderIcon' => 'menu',
    'helperText' => 'Format JPEG, PNG, atau WebP (Maks. 5 MB).',
])

@php
    $property = $wireModel;
    $photo = null;

    if (property_exists($this, $property)) {
        $photo = $this->{$property};
    }
@endphp

<div
    class="w-full"
    data-test="camera-image-upload"
    x-data="{
        cameraOpen: false,
        stream: null,
        async openCamera() {
            if (! navigator.mediaDevices?.getUserMedia) {
                this.$refs.fallbackCamera.click();

                return;
            }

            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                this.cameraOpen = true;
                await this.$nextTick();
                this.$refs.video.srcObject = this.stream;
                await this.$refs.video.play();
            } catch (error) {
                this.closeCamera();
                this.$refs.fallbackCamera.click();
            }
        },
        closeCamera() {
            this.stream?.getTracks().forEach((track) => track.stop());
            this.stream = null;
            this.cameraOpen = false;
        },
        async capture() {
            const video = this.$refs.video;
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth || 1280;
            canvas.height = video.videoHeight || 960;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));
            const file = new File([blob], 'kamera-' + Date.now() + '.jpg', { type: 'image/jpeg' });
            const input = this.$refs.gallery;
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));

            this.closeCamera();
        },
    }"
>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
        <div class="relative flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-dashed border-white/20 bg-white/[0.04]" data-test="camera-image-preview">
            @if ($photo && $photo->isPreviewable())
                <img src="{{ $photo->temporaryUrl() }}" alt="{{ __('Pratinjau Foto') }}" class="size-full object-cover">
            @elseif ($existingUrl)
                <img src="{{ $existingUrl }}" alt="{{ __('Foto saat ini') }}" class="size-full object-cover">
            @else
                <flux:icon :name="$placeholderIcon === 'receipt' ? 'receipt-percent' : 'photo'" class="size-8 text-zinc-400" />
            @endif

            <div wire:loading wire:target="{{ $property }}" class="absolute inset-0 flex items-center justify-center bg-black/60 text-xs text-white">
                {{ __('Memuat...') }}
            </div>
        </div>

        <div class="min-w-0 flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-amber-500/45 bg-amber-500/15 px-3.5 py-2 text-xs font-semibold text-amber-300 transition hover:bg-amber-500 hover:text-white sm:text-sm">
                    <flux:icon name="folder-open" variant="micro" />
                    {{ __('Pilih File / Galeri') }}
                    <input type="file" x-ref="gallery" wire:model="{{ $property }}" accept="image/jpeg,image/png,image/webp" class="hidden" data-test="camera-gallery-input">
                </label>

                <button
                    type="button"
                    @click="openCamera()"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-sky-500/40 bg-sky-500/15 px-3.5 py-2 text-xs font-semibold text-sky-300 transition hover:bg-sky-500 hover:text-white sm:text-sm"
                    data-test="camera-open-button"
                >
                    <flux:icon name="camera" variant="micro" />
                    {{ __('Ambil Foto') }}
                </button>

                <input type="file" x-ref="fallbackCamera" wire:model="{{ $property }}" accept="image/*" capture="environment" class="hidden" data-test="camera-fallback-input">

                @if ($photo)
                    <button
                        type="button"
                        wire:click="$set('{{ $property }}', null)"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-rose-500/40 bg-rose-500/15 px-3 py-2 text-xs font-semibold text-rose-300 transition hover:bg-rose-500 hover:text-white"
                        data-test="camera-remove-button"
                    >
                        {{ __('Hapus Foto') }}
                    </button>
                @endif
            </div>

            @if ($photo)
                <p class="max-w-[220px] truncate font-mono text-[11px] text-zinc-400">{{ $photo->getClientOriginalName() }}</p>
            @endif

            <p class="text-xs text-zinc-300">{{ $helperText }}</p>
            @error($property)
                <p class="text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Modal kamera live viewfinder --}}
    <div
        x-show="cameraOpen"
        x-cloak
        x-transition.opacity.duration.200ms
        class="fixed inset-0 z-[70] flex items-center justify-center bg-black/85 p-4 backdrop-blur-md"
        role="dialog"
        aria-modal="true"
        aria-label="{{ __('Kamera') }}"
        @keydown.escape.window="closeCamera()"
        data-test="camera-modal"
    >
        <div class="w-full max-w-lg space-y-3 rounded-3xl border border-white/15 bg-[#111114] p-4 shadow-[0_25px_70px_rgba(0,0,0,0.95)]">
            <video x-ref="video" autoplay playsinline class="aspect-[4/3] w-full rounded-2xl border border-white/15 bg-black object-cover"></video>

            <div class="grid grid-cols-2 gap-3">
                <button
                    type="button"
                    @click="closeCamera()"
                    class="btn-batal w-full cursor-pointer rounded-xl border border-rose-400/50 bg-rose-500/20 py-2.5 text-sm font-semibold text-rose-200 shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200 hover:bg-rose-600 hover:text-white"
                >
                    {{ __('Batal') }}
                </button>
                <x-primary-button size="md"
                    @click="capture()"
                    data-test="camera-capture-button"
                >
                    {{ __('Jepret & Gunakan Foto') }}
                </x-primary-button>
            </div>
        </div>
    </div>
</div>
