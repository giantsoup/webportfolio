@props([
    'name',
    'editHref',
    'deleteModal',
])

<div {{ $attributes->class('flex justify-end') }}>
    <div class="flex gap-1 max-sm:hidden">
        <flux:button :href="$editHref" wire:navigate size="sm" variant="ghost" icon="pencil-square" :tooltip="__('Edit')" :aria-label="__('Edit :name', ['name' => $name])" />

        <flux:modal.trigger :name="$deleteModal">
            <flux:button size="sm" variant="ghost" icon="trash" class="text-red-600! dark:text-red-400!" :tooltip="__('Delete')" :aria-label="__('Delete :name', ['name' => $name])" />
        </flux:modal.trigger>
    </div>

    <flux:dropdown align="end" class="sm:hidden">
        <flux:button variant="ghost" icon="ellipsis-vertical" class="size-11!" :aria-label="__('Actions for :name', ['name' => $name])" />

        <flux:menu>
            <flux:menu.item :href="$editHref" wire:navigate icon="pencil-square" class="py-2.5!">{{ __('Edit') }}</flux:menu.item>

            <flux:modal.trigger :name="$deleteModal">
                <flux:menu.item variant="danger" icon="trash" class="py-2.5!">{{ __('Delete') }}</flux:menu.item>
            </flux:modal.trigger>
        </flux:menu>
    </flux:dropdown>
</div>
