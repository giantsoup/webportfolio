<x-layouts::auth :title="__('Two-factor authentication')">
    <div class="flex flex-col gap-6">
        <div
            class="relative w-full h-auto"
            x-cloak
            x-data="{
                showRecoveryInput: @js($errors->has('recovery_code')),
                code: '',
                recovery_code: '',
                toggleInput() {
                    this.showRecoveryInput = !this.showRecoveryInput;

                    this.code = '';
                    this.recovery_code = '';

                    $dispatch('clear-2fa-auth-code');

                    $nextTick(() => {
                        this.showRecoveryInput
                            ? this.$refs.recovery_code?.focus()
                            : $dispatch('focus-2fa-auth-code');
                    });
                },
            }"
        >
            <div x-show="!showRecoveryInput">
                <x-auth-header
                    :title="__('Authentication code')"
                    :description="__('Enter the six-digit code from your authenticator app.')"
                />
            </div>

            <div x-show="showRecoveryInput">
                <x-auth-header
                    :title="__('Recovery code')"
                    :description="__('Enter one of the recovery codes you saved when you set up two-factor authentication.')"
                />
            </div>

            <form method="POST" action="{{ route('two-factor.login.store') }}">
                @csrf

                <div class="space-y-5 text-center">
                    <div x-show="!showRecoveryInput">
                        <div class="flex items-center justify-center my-5">
                            <flux:otp
                                x-model="code"
                                length="6"
                                name="code"
                                :label="__('Authentication code')"
                                label:sr-only
                                class="mx-auto"
                             />
                        </div>
                    </div>

                    <div x-show="showRecoveryInput">
                        <div class="my-5">
                            <flux:input
                                type="text"
                                name="recovery_code"
                                x-ref="recovery_code"
                                x-bind:required="showRecoveryInput"
                                :label="__('Recovery code')"
                                label:sr-only
                                class:input="font-mono"
                                autocomplete="one-time-code"
                                autocapitalize="none"
                                spellcheck="false"
                                x-model="recovery_code"
                            />
                        </div>
                    </div>

                    <flux:button
                        variant="primary"
                        type="submit"
                        class="w-full"
                    >
                        {{ __('Continue') }}
                    </flux:button>
                </div>

                <div class="mt-5 text-center">
                    <button
                        type="button"
                        @click="toggleInput()"
                        class="inline-flex min-h-11 cursor-pointer items-center rounded-sm px-2 text-sm font-medium text-zinc-600 underline decoration-zinc-300 underline-offset-4 transition-colors hover:text-accent-content hover:decoration-current dark:text-zinc-400 dark:decoration-zinc-600"
                    >
                        <span x-show="!showRecoveryInput">{{ __('Use a recovery code instead') }}</span>
                        <span x-show="showRecoveryInput">{{ __('Use an authentication code instead') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::auth>
