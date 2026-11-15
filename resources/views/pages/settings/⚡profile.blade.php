<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
}; ?>

<section class="flex w-full flex-col gap-6">
    @include('partials.settings-heading')

    <x-pages::settings.layout>
        <x-admin.panel :heading="__('Profile')" :description="__('Update your name and email address.')">
            <form wire:submit="updateProfileInformation" class="flex w-full flex-col gap-6">
                <flux:input wire:model="name" :label="__('Name')" type="text" required autocomplete="name" />

                <div class="flex flex-col gap-3">
                    <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                    @if ($this->hasUnverifiedEmail)
                        <flux:text>
                            {{ __('Your email address is unverified.') }}

                            <flux:link href="#" class="text-sm" wire:click.prevent="resendVerificationNotification">
                                {{ __('Re-send the verification email') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="font-medium text-emerald-700! dark:text-emerald-400!" role="status">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </flux:text>
                        @endif
                    @endif
                </div>

                <div class="flex items-center gap-4">
                    <flux:button variant="primary" type="submit" icon="check" data-test="update-profile-button">
                        {{ __('Save profile') }}
                    </flux:button>

                    <x-action-message on="profile-updated">
                        {{ __('Profile saved.') }}
                    </x-action-message>
                </div>
            </form>
        </x-admin.panel>

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>
</section>
