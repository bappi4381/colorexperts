@php
    $accent = filled($division->accent_color) ? $division->accent_color : null;
    $siteSettings = app(\App\Services\SettingsService::class);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page->meta_title ?: $page->title }} — Color Experts</title>
    @php
        $canonical = $page->canonical_url ?? null;
        if (blank($canonical)) {
            if (is_object($page) && method_exists($page, 'publicUrl')) {
                $canonical = \App\Support\PathCanonical::siteUrl($page->publicUrl());
            } else {
                $path = request()->getPathInfo() ?: '/';
                if ($path !== '/' && ! \App\Support\PathCanonical::isExemptFromTrailingSlash($path) && ! str_ends_with($path, '/')) {
                    $path = \App\Support\PathCanonical::withTrailingSlash($path);
                }
                $canonical = \App\Support\PathCanonical::siteUrl($path);
            }
        } elseif (! str_starts_with((string) $canonical, 'http')) {
            $path = \App\Support\PathCanonical::isExemptFromTrailingSlash((string) $canonical)
                ? '/'.ltrim((string) $canonical, '/')
                : \App\Support\PathCanonical::withTrailingSlash((string) $canonical);
            $canonical = \App\Support\PathCanonical::siteUrl($path);
        }
    @endphp
    <link rel="canonical" href="{{ $canonical }}">
    @if ($page->meta_description ?? null)
        <meta name="description" content="{{ $page->meta_description }}">
    @endif
    @php
        $resolvedRobots = is_object($page) && method_exists($page, 'resolvedRobots')
            ? $page->resolvedRobots()
            : ($page->robots ?? null);
    @endphp
    @if (filled($resolvedRobots))
        <meta name="robots" content="{{ $resolvedRobots }}">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:title" content="{{ $page->meta_title ?: $page->title }}">
    @if ($page->meta_description ?? null)
        <meta property="og:description" content="{{ $page->meta_description }}">
    @endif
    @if ($page->og_image ?? null)
        <meta property="og:image" content="{{ $page->og_image }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($accent)
        <style>:root { --ce-accent: {{ $accent }}; --ce-accent-deep: color-mix(in srgb, {{ $accent }} 78%, black); }</style>
    @endif
    {!! $siteSettings->get('scripts_head', '', $division) !!}
</head>
<body class="overflow-x-clip bg-surface text-ink">
    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[80] focus:rounded-md focus:bg-white focus:px-3 focus:py-2">
        Skip to content
    </a>

    <div class="sticky top-0 z-50">
        @include('front.partials.utility-bar', ['division' => $division, 'siteSettings' => $siteSettings])
        @include('front.partials.site-header', [
            'division' => $division,
            'menu' => $menu ?? [],
            'siteSettings' => $siteSettings,
        ])
    </div>

    <main id="content">
        @yield('content')
    </main>

    @include('front.partials.site-footer', [
        'division' => $division,
        'siteSettings' => $siteSettings,
    ])

    {!! $siteSettings->get('scripts_body', '', $division) !!}
</body>
</html>
