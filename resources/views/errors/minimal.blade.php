@php
    $code = trim($__env->yieldContent('code'));
    $message = trim($__env->yieldContent('message'));

    [$heading, $guidance] = match ($code) {
        '404' => ['Page not found.', 'The link may be out of date, or the page may have moved. The work index and the home page are still here.'],
        '419' => ['Page expired.', 'The form sat open too long. Go back, refresh the page, and send it again.'],
        '429' => ['Too many requests.', 'Wait a minute, then try again.'],
        '503' => ['Down for maintenance.', 'The site is being updated. Check back in a few minutes.'],
        default => [filled($message) ? str($message)->finish('.')->toString() : 'Something went wrong.', 'Head back to the home page, or try again in a moment.'],
    };
@endphp

<x-layouts::public :title="$__env->yieldContent('title')">
    <section aria-labelledby="error-title" class="mx-auto max-w-screen-2xl px-4 py-20 sm:px-8">
        <p class="portfolio-text-outline font-display text-[clamp(7rem,26vw,20rem)] leading-[0.8] font-black" aria-hidden="true">{{ $code }}</p>
        <h1 id="error-title" class="mt-8 font-display text-[clamp(3rem,8vw,7rem)] leading-[0.85] font-black uppercase">{{ $heading }}</h1>
        <p class="mt-6 max-w-xl text-lg leading-relaxed text-portfolio-fog">{{ $guidance }}</p>
        <div class="mt-10 flex flex-wrap gap-2">
            <x-public.button :href="route('home')">Go to home</x-public.button>
            <x-public.button :href="route('projects.index')" variant="bone">Browse all work</x-public.button>
        </div>
    </section>
</x-layouts::public>
