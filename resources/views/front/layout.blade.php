@php
    use App\Models\Division;

    $accent = $division->accent_color ?: '#2563EB';
    $blocks = $page->blocks ?? [];
    $firstType = $blocks[0]['type'] ?? null;
    $hasHeroFirst = $firstType === 'hero';
    $navDivisions = Division::navigation();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->meta_title ?: $page->title }} — Color Experts</title>
    @if ($page->meta_description)
        <meta name="description" content="{{ $page->meta_description }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>:root { --ce-accent: {{ $accent }}; --ce-accent-deep: color-mix(in srgb, {{ $accent }} 78%, black); }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ $hasHeroFirst ? 'ce-has-hero' : '' }}">
    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[80] focus:rounded-md focus:bg-white focus:px-3 focus:py-2">
        Skip to content
    </a>

    <header
        class="ce-site-header absolute inset-x-0 top-0 z-50 {{ $hasHeroFirst ? 'text-white' : 'border-b border-line bg-paper text-ink' }}"
    >
        <div class="ce-container flex items-center justify-between gap-4 py-4 md:py-5">
            <a href="{{ $division->homeUrl() }}" class="font-display text-xl font-extrabold tracking-tight md:text-2xl">
                Color Experts
            </a>

            <nav class="hidden items-center gap-1 text-sm font-medium md:flex" aria-label="Divisions">
                @foreach ($navDivisions as $navDivision)
                    @php $isActive = $navDivision->isActiveDivision($division); @endphp
                    <a
                        href="{{ $navDivision->homeUrl() }}"
                        @if ($isActive) aria-current="page" @endif
                        class="rounded-md px-3 py-2 transition {{ $isActive ? 'bg-white/15 font-semibold' : 'opacity-80 hover:opacity-100' }} {{ $hasHeroFirst ? '' : ($isActive ? 'bg-ink/5 text-ink' : 'text-ink-soft hover:text-ink') }}"
                    >
                        {{ $navDivision->name }}
                    </a>
                @endforeach
            </nav>

            <details class="relative md:hidden">
                <summary class="list-none cursor-pointer rounded-md border px-3 py-2 text-sm font-semibold {{ $hasHeroFirst ? 'border-white/30' : 'border-line' }}">
                    Menu
                </summary>
                <div class="absolute end-0 z-50 mt-2 min-w-56 rounded-lg border border-line bg-white p-3 text-ink shadow-lg">
                    <div class="mb-3 flex flex-col gap-1 border-b border-line pb-3 text-sm">
                        @foreach ($navDivisions as $navDivision)
                            @php $isActive = $navDivision->isActiveDivision($division); @endphp
                            <a
                                href="{{ $navDivision->homeUrl() }}"
                                @if ($isActive) aria-current="page" @endif
                                class="rounded-md px-2 py-2 text-center {{ $isActive ? 'bg-paper-deep font-semibold' : '' }}"
                            >
                                {{ $navDivision->name }}
                            </a>
                        @endforeach
                    </div>
                    @include('front.partials.menu', ['menu' => $menu, 'variant' => 'mobile'])
                </div>
            </details>
        </div>

        <div class="ce-container hidden border-t {{ $hasHeroFirst ? 'border-white/15' : 'border-line' }} md:block">
            @include('front.partials.menu', ['menu' => $menu, 'variant' => 'desktop'])
        </div>
    </header>

    <main id="content">
        @yield('content')
    </main>

    <footer class="mt-20 border-t border-line bg-ink text-white">
        <div class="ce-container flex flex-col gap-6 py-12 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="font-display text-2xl font-extrabold tracking-tight">Color Experts</p>
                <p class="mt-2 max-w-md text-sm text-white/70">
                    {{ $division->tagline ?: 'Image, video, and IT craft — built for brands that care about every pixel.' }}
                </p>
            </div>
            <nav class="flex flex-wrap gap-4 text-sm text-white/80" aria-label="Divisions footer">
                @foreach ($navDivisions as $navDivision)
                    <a href="{{ $navDivision->homeUrl() }}" class="hover:text-white">{{ $navDivision->name }}</a>
                @endforeach
            </nav>
        </div>
    </footer>
</body>
</html>
