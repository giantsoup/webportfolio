<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

@php
    $isPublicSite ??= false;
    $siteName = $isPublicSite ? 'Taylor Portfolio' : config('app.name', 'Laravel');
@endphp

<title>
    {{ filled($title ?? null) ? $title.' - '.$siteName : $siteName }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">

@unless ($isPublicSite)
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
@endunless

@vite([$isPublicSite ? 'resources/css/portfolio.css' : 'resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
