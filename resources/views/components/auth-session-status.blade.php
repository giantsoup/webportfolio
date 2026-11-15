@props([
    'status',
])

@if ($status)
    <div {{ $attributes->merge(['class' => 'text-sm font-medium text-emerald-700 dark:text-emerald-400', 'role' => 'status']) }}>
        {{ $status }}
    </div>
@endif
