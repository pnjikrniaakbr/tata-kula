<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="w-full space-y-6">
            <flux:input wire:model="name" icon="user" :label="__('Name')" type="text" required autofocus autocomplete="name" class:input="glass-input" />

            <flux:input wire:model="email" icon="envelope" :label="__('Email')" type="email" required autocomplete="email" class:input="glass-input" />

            <div class="flex items-center gap-4">
                <button
                    type="submit"
                    class="transform cursor-pointer rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 px-6 py-2.5 text-sm font-bold text-white shadow-[0_0_20px_rgba(245,158,11,0.35)] transition-all hover:from-amber-400 hover:to-amber-500 active:scale-95"
                >
                    {{ __('Save') }}
                </button>
            </div>
        </form>

        <livewire:settings.delete-user-form />
    </x-settings.layout>
</section>
