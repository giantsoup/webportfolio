<?php

use Livewire\Component;

new class extends Component {}; ?>

<section>
    <x-admin.panel :heading="__('Delete account')" :description="__('Permanently delete your account and sign out. This cannot be undone.')">
        <div>
            <flux:modal.trigger name="confirm-user-deletion">
                <flux:button variant="danger" icon="trash" data-test="delete-user-button">
                    {{ __('Delete account') }}
                </flux:button>
            </flux:modal.trigger>
        </div>
    </x-admin.panel>

    <livewire:pages::settings.delete-user-modal />
</section>
