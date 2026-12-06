<section class="mt-10 space-y-4 rounded-2xl border border-rose-500/20 bg-rose-500/10 p-6 text-rose-300" data-test="danger-zone">
    <div class="relative">
        <flux:heading class="!text-rose-200">{{ __('Delete account') }}</flux:heading>
        <flux:subheading class="!text-rose-300/80">{{ __('Delete your account and all of its resources') }}</flux:subheading>
    </div>

    <flux:modal.trigger name="confirm-user-deletion">
        <button
            type="button"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
            class="rounded-xl border border-rose-500/30 bg-rose-500/20 px-4 py-2.5 text-sm font-semibold text-rose-400 transition hover:bg-rose-500/30"
        >
            {{ __('Delete account') }}
        </button>
    </flux:modal.trigger>

    <flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="w-[95vw] sm:w-full max-w-lg max-h-[85vh] overflow-y-auto">
        <form method="POST" wire:submit="deleteUser" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Are you sure you want to delete your account?') }}</flux:heading>

                <flux:subheading>
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                </flux:subheading>
            </div>

            <flux:input wire:model="password" :label="__('Password')" type="password" viewable class:input="glass-input" />

            <div class="flex justify-end space-x-2 rtl:space-x-reverse">
                <flux:modal.close>
                    <button type="button" class="btn-batal rounded-xl px-4 py-2.5 text-sm font-semibold border border-rose-400/50 bg-rose-500/20 text-rose-200 transition-all duration-200 hover:bg-rose-600 hover:text-white">
                        {{ __('Cancel') }}
                    </button>
                </flux:modal.close>

                <button type="submit" class="rounded-xl border border-rose-500/30 bg-rose-500/20 px-4 py-2.5 text-sm font-semibold text-rose-400 transition hover:bg-rose-500/30">
                    {{ __('Delete account') }}
                </button>
            </div>
        </form>
    </flux:modal>
</section>
