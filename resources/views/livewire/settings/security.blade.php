<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Security settings') }}</flux:heading>

    <x-settings.layout :heading="__('Update password')" :subheading="__('Ensure your account is using a long, random password to stay secure')">
        <form method="POST" wire:submit="updatePassword" class="space-y-6">
            <flux:input
                wire:model="current_password"
                :label="__('Current password')"
                type="password"
                icon="lock-closed"
                required
                autocomplete="current-password"
                viewable
                class:input="glass-input"
            />
            <flux:input
                wire:model="password"
                :label="__('New password')"
                type="password"
                icon="lock-closed"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
                class:input="glass-input"
            />
            <flux:input
                wire:model="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                icon="lock-closed"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
                class:input="glass-input"
            />

            <div class="flex items-center gap-4">
                <button
                    type="submit"
                    class="transform cursor-pointer rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 px-6 py-2.5 text-sm font-bold text-white shadow-[0_0_20px_rgba(245,158,11,0.35)] transition-all hover:from-amber-400 hover:to-amber-500 active:scale-95"
                    data-test="update-password-button"
                >
                    {{ __('Save') }}
                </button>
            </div>
        </form>


    </x-settings.layout>

</section>
