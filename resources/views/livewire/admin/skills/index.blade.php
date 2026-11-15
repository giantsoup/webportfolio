<div class="flex flex-col gap-6">
    <x-admin.page-header
        :kicker="__('Content')"
        :heading="__('Skills')"
        :description="__('Manage the capability tiles and project taxonomy.')"
    >
        <flux:button :href="route('admin.skills.create')" wire:navigate variant="primary" icon="plus">{{ __('New skill') }}</flux:button>
    </x-admin.page-header>

    <x-admin.status />

    <x-admin.panel class="py-2">
        <flux:table class="relative">
            <flux:table.columns>
                <flux:table.column>{{ __('Skill') }}</flux:table.column>
                <flux:table.column class="max-sm:hidden">{{ __('Category') }}</flux:table.column>
                <flux:table.column>{{ __('Accent') }}</flux:table.column>
                <flux:table.column align="end"><span class="sr-only">{{ __('Actions') }}</span></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($skills as $skill)
                    <flux:table.row wire:key="skill-row-{{ $skill->id }}">
                        <flux:table.cell variant="strong" class="max-sm:w-full max-sm:max-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <a href="{{ route('admin.skills.edit', $skill) }}" wire:navigate class="truncate hover:text-accent-content">{{ $skill->name }}</a>
                                @if ($skill->is_featured)
                                    <flux:badge size="sm" color="rose" icon="star" class="max-sm:hidden">{{ __('Featured') }}</flux:badge>
                                    <flux:icon.star variant="micro" class="shrink-0 text-accent-content sm:hidden" aria-hidden="true" />
                                    <span class="sr-only sm:hidden">{{ __('Featured') }}</span>
                                @endif
                            </div>
                            <p class="mt-0.5 truncate font-mono text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ $skill->slug }}</p>
                        </flux:table.cell>
                        <flux:table.cell class="max-sm:hidden">{{ $skill->category }}</flux:table.cell>
                        <flux:table.cell>
                            <span class="inline-flex items-center gap-2 font-mono text-xs">
                                <span class="size-3 shrink-0 rounded-xs ring-1 ring-zinc-900/10 dark:ring-white/20" style="background-color: {{ $skill->accent_color }};" aria-hidden="true"></span>
                                <span class="max-sm:sr-only">{{ $skill->accent_color }}</span>
                            </span>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <x-admin.row-actions :name="$skill->name" :edit-href="route('admin.skills.edit', $skill)" :delete-modal="'delete-skill-'.$skill->id" />
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="4" class="py-10 text-center whitespace-normal">
                            <p>{{ __('No skills yet.') }}</p>
                            <flux:button :href="route('admin.skills.create')" wire:navigate size="sm" icon="plus" class="mt-4">{{ __('New skill') }}</flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </x-admin.panel>

    @foreach ($skills as $skill)
        <x-admin.confirm-modal
            wire:key="delete-skill-modal-{{ $skill->id }}"
            :name="'delete-skill-'.$skill->id"
            :heading="__('Delete :name?', ['name' => $skill->name])"
            :description="__('The skill is removed from the home page and from every project that uses it. This cannot be undone.')"
            :confirm-label="__('Delete skill')"
            icon="trash"
            action="delete({{ $skill->id }})"
        />
    @endforeach
</div>
