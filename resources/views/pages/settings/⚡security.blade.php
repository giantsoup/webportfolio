<?php

use App\Concerns\PasswordValidationRules;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Security settings')] class extends Component {
    use PasswordValidationRules;

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public bool $canManageTwoFactor;

    public bool $twoFactorEnabled;

    public bool $requiresConfirmation;

    /**
     * Mount the component.
     */
    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        if ($this->canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication(auth()->user());
            }

            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }
    }

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }

    /**
     * Handle the two-factor authentication enabled event.
     */
    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->twoFactorEnabled = true;
    }

    /**
     * Disable two-factor authentication for the user.
     */
    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $disableTwoFactorAuthentication(auth()->user());

        $this->twoFactorEnabled = false;
    }
}; ?>

<section class="flex w-full flex-col gap-6">
    @include('partials.settings-heading')

    <x-pages::settings.layout>
        <x-admin.panel :heading="__('Update password')" :description="__('Use a long, random password that you do not use anywhere else.')">
        <form method="POST" wire:submit="updatePassword" class="flex flex-col gap-6">
            <flux:input
                wire:model="current_password"
                :label="__('Current password')"
                type="password"
                required
                autocomplete="current-password"
                viewable
            />
            <flux:input
                wire:model="password"
                :label="__('New password')"
                type="password"
                required
                autocomplete="new-password"
                viewable
            />
            <flux:input
                wire:model="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                viewable
            />

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" icon="check" data-test="update-password-button">
                    {{ __('Save password') }}
                </flux:button>

                <x-action-message on="password-updated">
                    {{ __('Password saved.') }}
                </x-action-message>
            </div>
        </form>
        </x-admin.panel>

        @if ($canManageTwoFactor)
            <x-admin.panel :heading="__('Two-factor authentication')" :description="__('Ask for a code from your authenticator app each time you log in.')">
                <x-slot:actions>
                    <flux:badge size="sm" :color="$twoFactorEnabled ? 'emerald' : 'zinc'" class="shrink-0">{{ $twoFactorEnabled ? __('Enabled') : __('Off') }}</flux:badge>
                </x-slot:actions>

                <div class="flex flex-col gap-6" wire:cloak>
                    @if ($twoFactorEnabled)
                        <flux:text>
                            {{ __('You are asked for a six-digit code from your authenticator app each time you log in.') }}
                        </flux:text>

                        <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />

                        <div>
                            <flux:modal.trigger name="disable-two-factor">
                                <flux:button variant="danger">
                                    {{ __('Disable 2FA') }}
                                </flux:button>
                            </flux:modal.trigger>

                            <x-admin.confirm-modal
                                name="disable-two-factor"
                                :heading="__('Disable two-factor authentication?')"
                                :description="__('Your account will be protected by your password only, and your recovery codes stop working.')"
                                :confirm-label="__('Disable 2FA')"
                                action="disable"
                            />
                        </div>
                    @else
                        <flux:text>
                            {{ __('Once enabled, logging in also needs a six-digit code from an authenticator app on your phone.') }}
                        </flux:text>

                        <div>
                            <flux:modal.trigger name="two-factor-setup-modal">
                                <flux:button
                                    variant="primary"
                                    icon="shield-check"
                                    wire:click="$dispatch('start-two-factor-setup')"
                                >
                                    {{ __('Enable 2FA') }}
                                </flux:button>
                            </flux:modal.trigger>

                            <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
                        </div>
                    @endif
                </div>
            </x-admin.panel>
        @endif
    </x-pages::settings.layout>
</section>
