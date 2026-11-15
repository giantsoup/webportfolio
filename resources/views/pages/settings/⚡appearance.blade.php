<?php

use Livewire\Component;
use Livewire\Attributes\Title;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="flex w-full flex-col gap-6">
    @include('partials.settings-heading')

    <x-pages::settings.layout>
        <x-admin.panel :heading="__('Appearance')" :description="__('Choose how the back office looks on this device.')">
            <flux:radio.group x-data variant="segmented" x-model="$flux.appearance" :aria-label="__('Appearance')" class="w-full sm:max-w-sm [&_ui-radio]:min-w-0 max-sm:[&_ui-radio]:px-2">
                <flux:radio value="light" icon="sun">{{ __('Light') }}</flux:radio>
                <flux:radio value="dark" icon="moon">{{ __('Dark') }}</flux:radio>
                <flux:radio value="system" icon="computer-desktop">{{ __('System') }}</flux:radio>
            </flux:radio.group>
        </x-admin.panel>
    </x-pages::settings.layout>
</section>
