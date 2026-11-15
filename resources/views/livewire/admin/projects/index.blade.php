<div class="flex flex-col gap-6">
    <x-admin.page-header
        :kicker="__('Content')"
        :heading="__('Projects')"
        :description="__('Manage the public work index and project detail pages.')"
    >
        <flux:button :href="route('admin.projects.import')" wire:navigate icon="arrow-down-tray">{{ __('Import from GitHub') }}</flux:button>
        <flux:button :href="route('admin.projects.create')" wire:navigate variant="primary" icon="plus">{{ __('New project') }}</flux:button>
    </x-admin.page-header>

    <x-admin.status />

    <x-admin.panel class="py-2">
        <flux:table :paginate="$projects" class="relative">
            <flux:table.columns>
                <flux:table.column>{{ __('Project') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('Category') }}</flux:table.column>
                <flux:table.column class="max-sm:hidden">{{ __('Status') }}</flux:table.column>
                <flux:table.column class="max-sm:hidden">{{ __('Published') }}</flux:table.column>
                <flux:table.column align="end"><span class="sr-only">{{ __('Actions') }}</span></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($projects as $project)
                    <flux:table.row wire:key="project-row-{{ $project->id }}">
                        <flux:table.cell variant="strong" class="max-sm:w-full max-sm:max-w-0 sm:max-w-xs">
                            <a href="{{ route('admin.projects.edit', $project) }}" wire:navigate class="block truncate hover:text-accent-content">{{ $project->title }}</a>
                            <p class="mt-0.5 truncate font-mono text-xs font-normal text-zinc-500 dark:text-zinc-400">/work/{{ $project->slug }}</p>
                            <div class="mt-2 sm:hidden">
                                <x-admin.project-status :project="$project" />
                            </div>
                        </flux:table.cell>
                        <flux:table.cell class="max-md:hidden">{{ $project->category }}</flux:table.cell>
                        <flux:table.cell class="max-sm:hidden">
                            <x-admin.project-status :project="$project" />
                        </flux:table.cell>
                        <flux:table.cell class="tabular-nums max-sm:hidden">{{ $project->published_at?->format('M j, Y') ?? '—' }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <x-admin.row-actions :name="$project->title" :edit-href="route('admin.projects.edit', $project)" :delete-modal="'delete-project-'.$project->id" />
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="py-10 text-center whitespace-normal">
                            <p>{{ __('No projects yet.') }}</p>
                            <flux:button :href="route('admin.projects.create')" wire:navigate size="sm" icon="plus" class="mt-4">{{ __('New project') }}</flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </x-admin.panel>

    @foreach ($projects as $project)
        <x-admin.confirm-modal
            wire:key="delete-project-modal-{{ $project->id }}"
            :name="'delete-project-'.$project->id"
            :heading="__('Delete :name?', ['name' => $project->title])"
            :description="__('The project, its page and its featured image are removed from the site. This cannot be undone.')"
            :confirm-label="__('Delete project')"
            icon="trash"
            action="delete({{ $project->id }})"
        />
    @endforeach
</div>
