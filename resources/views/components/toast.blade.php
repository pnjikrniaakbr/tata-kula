<div
    x-data="{
        toasts: [],
        add(detail) {
            const data = Array.isArray(detail) ? detail[0] : detail;
            const id = Date.now() + Math.random();
            const toast = {
                id: id,
                type: data.type || 'info',
                message: data.message || (typeof data === 'string' ? data : ''),
            };
            this.toasts.push(toast);
            setTimeout(() => this.remove(id), 3000);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:notify.window="add($event.detail)"
    class="fixed top-4 right-4 z-50 flex flex-col gap-2 w-full max-w-sm pointer-events-none"
    role="region"
    aria-label="{{ __('Notifikasi') }}"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="true"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-2"
            x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
            x-transition:leave-end="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-2"
            :class="{
                'bg-emerald-50 border-emerald-200 text-emerald-900 dark:bg-emerald-950 dark:border-emerald-800 dark:text-emerald-100': toast.type === 'success',
                'bg-rose-50 border-rose-200 text-rose-900 dark:bg-rose-950 dark:border-rose-800 dark:text-rose-100': toast.type === 'danger' || toast.type === 'error',
                'bg-amber-50 border-amber-200 text-amber-900 dark:bg-amber-950 dark:border-amber-800 dark:text-amber-100': toast.type === 'info' || toast.type === 'warning',
            }"
            class="pointer-events-auto flex items-start gap-3 rounded-xl border p-4 shadow-lg text-sm"
            data-test="toast-notification"
        >
            <div class="flex-1 font-medium" x-text="toast.message"></div>
            <button
                type="button"
                @click="remove(toast.id)"
                class="opacity-60 hover:opacity-100 transition-opacity"
                aria-label="{{ __('Tutup') }}"
            >
                <flux:icon icon="x-mark" class="size-4" />
            </button>
        </div>
    </template>
</div>
