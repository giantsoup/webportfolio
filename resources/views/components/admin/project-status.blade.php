@props(['project'])

<div {{ $attributes->class('flex flex-wrap items-center gap-1.5') }}>
    <flux:badge size="sm" :color="$project->is_published ? 'emerald' : 'zinc'">{{ $project->is_published ? __('Published') : __('Draft') }}</flux:badge>

    @if ($project->is_featured)
        <flux:badge size="sm" color="rose" icon="star">{{ __('Featured') }}</flux:badge>
    @endif
</div>
