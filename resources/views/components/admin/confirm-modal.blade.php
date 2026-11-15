@props([
    'name',
    'heading',
    'action',
    'confirmLabel',
    'description' => null,
    'variant' => 'danger',
    'icon' => null,
])

<flux:modal :name="$name" {{ $attributes->class('w-full max-w-md') }}>
    <div class="space-y-6">
        <div class="pe-8">
            <flux:heading size="lg" level="2" class="break-words">{{ $heading }}</flux:heading>

            @if ($description)
                <flux:text class="mt-2">{{ $description }}</flux:text>
            @endif
        </div>

        <div class="flex flex-wrap justify-end gap-2">
            <flux:modal.close>
                <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>

            <flux:modal.close>
                <flux:button :variant="$variant" :icon="$icon" wire:click="{{ $action }}">{{ $confirmLabel }}</flux:button>
            </flux:modal.close>
        </div>
    </div>
</flux:modal>
