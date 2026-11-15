<div class="flex flex-col gap-6">
    <nav aria-label="{{ __('Settings') }}" class="-mt-2 flex gap-1 overflow-x-auto overflow-y-hidden border-b border-zinc-200 dark:border-zinc-700">
        @foreach ([
            'profile.edit' => __('Profile'),
            'security.edit' => __('Security'),
            'appearance.edit' => __('Appearance'),
        ] as $routeName => $label)
            <a
                href="{{ route($routeName) }}"
                wire:navigate
                @if (request()->routeIs($routeName)) aria-current="page" @endif
                @class([
                    'flex h-11 shrink-0 items-center border-b-2 px-3 font-ui text-xs font-bold tracking-[0.16em] uppercase transition-colors',
                    'border-accent text-accent-content' => request()->routeIs($routeName),
                    'border-transparent text-zinc-600 hover:border-zinc-300 hover:text-zinc-900 dark:text-zinc-400 dark:hover:border-zinc-600 dark:hover:text-white' => ! request()->routeIs($routeName),
                ])
            >{{ $label }}</a>
        @endforeach
    </nav>

    <div class="flex w-full max-w-2xl flex-col gap-6">
        {{ $slot }}
    </div>
</div>
