<?php

use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public array $recoveryCodes = [];

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->loadRecoveryCodes();
    }

    /**
     * Generate new recovery codes for the user.
     */
    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generateNewRecoveryCodes): void
    {
        $generateNewRecoveryCodes(auth()->user());

        $this->loadRecoveryCodes();
    }

    /**
     * Load the recovery codes for the user.
     */
    private function loadRecoveryCodes(): void
    {
        $user = auth()->user();

        if ($user->hasEnabledTwoFactorAuthentication() && $user->two_factor_recovery_codes) {
            try {
                $this->recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true);
            } catch (Exception) {
                $this->addError('recoveryCodes', 'Failed to load recovery codes');

                $this->recoveryCodes = [];
            }
        }
    }
}; ?>

<div
    class="flex flex-col gap-4 rounded-lg border border-zinc-200 bg-zinc-50 p-4 sm:p-5 dark:border-zinc-700 dark:bg-zinc-950"
    wire:cloak
    x-data="{ showRecoveryCodes: false }"
>
    <div>
        <h3 class="flex items-center gap-2 text-sm font-semibold text-zinc-900 dark:text-white">
            <flux:icon.lock-closed variant="outline" class="size-4 text-zinc-500 dark:text-zinc-400" />
            {{ __('Recovery codes') }}
        </h3>
        <flux:text class="mt-1">
            {{ __('Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.') }}
        </flux:text>
    </div>

    <div>
        <div class="flex flex-wrap items-center gap-2">
            <flux:button
                x-show="!showRecoveryCodes"
                icon="eye"
                icon:variant="outline"
                @click="showRecoveryCodes = true;"
                aria-expanded="false"
                aria-controls="recovery-codes-section"
            >
                {{ __('View recovery codes') }}
            </flux:button>

            <flux:button
                x-show="showRecoveryCodes"
                icon="eye-slash"
                icon:variant="outline"
                @click="showRecoveryCodes = false"
                aria-expanded="true"
                aria-controls="recovery-codes-section"
            >
                {{ __('Hide recovery codes') }}
            </flux:button>

            @if (filled($recoveryCodes))
                <flux:modal.trigger name="regenerate-recovery-codes">
                    <flux:button x-show="showRecoveryCodes" icon="arrow-path" variant="ghost">
                        {{ __('Regenerate codes') }}
                    </flux:button>
                </flux:modal.trigger>

                <x-admin.confirm-modal
                    name="regenerate-recovery-codes"
                    :heading="__('Regenerate recovery codes?')"
                    :description="__('The current codes stop working straight away. Save the new ones somewhere safe.')"
                    :confirm-label="__('Regenerate codes')"
                    icon="arrow-path"
                    action="regenerateRecoveryCodes"
                />
            @endif
        </div>

        <div
            x-show="showRecoveryCodes"
            x-transition
            id="recovery-codes-section"
            class="relative overflow-hidden"
            x-bind:aria-hidden="!showRecoveryCodes"
        >
            <div class="mt-3 space-y-3">
                @error('recoveryCodes')
                    <flux:callout variant="danger" icon="x-circle" heading="{{$message}}"/>
                @enderror

                @if (filled($recoveryCodes))
                    <div
                        class="grid gap-1 rounded-md border border-zinc-200 bg-white p-4 font-mono text-sm text-zinc-900 sm:grid-cols-2 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        role="list"
                        aria-label="{{ __('Recovery codes') }}"
                    >
                        @foreach($recoveryCodes as $code)
                            <div
                                role="listitem"
                                class="select-text"
                                wire:loading.class="opacity-50 animate-pulse"
                            >
                                {{ $code }}
                            </div>
                        @endforeach
                    </div>
                    <flux:text class="text-xs">
                        {{ __('Each recovery code can be used once to access your account and will be removed after use. If you need more, regenerate the codes.') }}
                    </flux:text>
                @endif
            </div>
        </div>
    </div>
</div>
