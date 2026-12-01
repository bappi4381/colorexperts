@php
    $logoUrl = $division->getFirstMediaUrl('logo') ?: null;
    $companyName = $siteSettings->get('company_name', 'Color Experts', $division) ?: 'Color Experts';

    $uploadUrl = $division->has_upload
        ? (blank($division->url_prefix)
            ? route('front.upload-files')
            : route('front.division.upload-files', ['prefix' => $division->url_prefix]))
        : null;

    $currentPath = trim(request()->path(), '/');
    $homePath = trim((string) ($division->url_prefix ?? ''), '/');
    $isHome = $currentPath === $homePath;

    $showQuoteCta = $division->has_quote;
    $ctaUrl = $division->primaryCtaUrl();
    $ctaLabel = $division->primaryCtaLabel();
    $topbarNodes = $topbarMenu ?? [];
@endphp

<header class="ce-site-header bg-[var(--ce-nav,#0b2a4a)] text-white" data-site-header>
    <div class="ce-container">
        <div class="ce-site-header-main flex min-h-[68px] items-center gap-4 min-[1241px]:min-h-[84px]">
            <a href="{{ url('/') }}" class="ce-site-logo flex shrink-0 items-center gap-2.5 font-extrabold uppercase leading-tight tracking-wide">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="h-10 w-auto min-[1241px]:h-12">
                @else
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded border border-white/50 bg-white/10 text-[15px] font-bold min-[1241px]:h-12 min-[1241px]:w-12" aria-hidden="true">CE</span>
                    <span class="flex min-w-0 flex-col text-[16px] min-[1241px]:text-[19px]">
                        <span class="truncate">{{ $companyName }}</span>
                        <span class="text-[12px] font-semibold normal-case tracking-normal text-white/80 min-[1241px]:text-[15px]">{{ $division->navTagline() }}</span>
                    </span>
                @endif
            </a>

            <nav class="ce-primary-nav hidden min-w-0 flex-1 min-[1241px]:block" aria-label="Primary">
                @include('front.partials.menu-items', [
                    'nodes' => $menu ?? [],
                    'variant' => 'header',
                    'depth' => 1,
                    'currentPath' => $currentPath,
                    'isHome' => $isHome,
                    'activePageId' => isset($page) && is_object($page) ? ($page->id ?? null) : null,
                    'uploadUrl' => $uploadUrl,
                    'division' => $division,
                ])
            </nav>

            <div class="ms-auto flex shrink-0 items-center gap-3">
                @if ($showQuoteCta)
                    <a href="{{ $ctaUrl }}" class="ce-nav-cta hidden rounded-full border-2 border-white bg-white px-5 py-2.5 text-[13.5px] font-extrabold uppercase tracking-wide text-[var(--ce-nav,#0b2a4a)] shadow-[0_0_0_3px_rgba(255,255,255,0.18)] hover:border-[#fbbf24] hover:bg-[#fbbf24] min-[1241px]:inline-flex">
                        {{ $ctaLabel }}
                    </a>
                @else
                    <a href="{{ $ctaUrl }}" class="ce-nav-cta hidden rounded-full border-2 border-white bg-white px-5 py-2.5 text-[13.5px] font-extrabold uppercase tracking-wide text-[var(--ce-nav,#0b2a4a)] shadow-[0_0_0_3px_rgba(255,255,255,0.18)] hover:border-[#fbbf24] hover:bg-[#fbbf24] min-[1241px]:inline-flex">
                        {{ $ctaLabel }}
                    </a>
                @endif

                <button type="button" class="ce-nav-burger inline-flex items-center rounded-lg border border-white/40 px-3.5 py-2 text-sm font-bold min-[1241px]:hidden" data-nav-drawer-open aria-expanded="false" aria-controls="ce-nav-drawer">
                    Menu
                </button>
            </div>
        </div>
    </div>

    <div id="ce-mega-host" class="relative">
        @include('front.partials.menu-items', [
            'nodes' => $menu ?? [],
            'variant' => 'mega-host',
            'depth' => 1,
            'currentPath' => $currentPath,
            'isHome' => $isHome,
            'activePageId' => isset($page) && is_object($page) ? ($page->id ?? null) : null,
        ])
    </div>

    <div id="ce-nav-drawer" class="ce-nav-drawer fixed inset-0 z-[60] hidden overflow-auto bg-[var(--ce-nav,#0b2a4a)] p-4 pb-28 text-white min-[1241px]:hidden" data-nav-drawer role="dialog" aria-modal="true" aria-label="Menu">
        <div class="mb-4 flex items-center justify-between">
            <strong class="text-lg">Menu</strong>
            <button type="button" class="rounded-lg border border-white/40 px-3 py-2 text-sm font-bold" data-nav-drawer-close>Close</button>
        </div>

        @include('front.partials.menu-items', [
            'nodes' => $menu ?? [],
            'variant' => 'drawer',
            'depth' => 1,
            'currentPath' => $currentPath,
            'isHome' => $isHome,
            'activePageId' => isset($page) && is_object($page) ? ($page->id ?? null) : null,
            'uploadUrl' => $uploadUrl,
            'division' => $division,
            'videoHomeUrl' => \App\Models\Division::video()?->homeUrl(),
        ])

        @if ($topbarNodes !== [])
            <div class="mt-4 flex flex-wrap gap-x-4 gap-y-2 border-t border-white/15 pt-3 text-sm text-white/80">
                @foreach ($topbarNodes as $node)
                    @if (filled($node['url'] ?? null))
                        <a href="{{ $node['url'] }}" class="hover:text-white">{{ $node['title'] }}</a>
                    @endif
                @endforeach
            </div>
        @endif

        <div class="fixed inset-x-0 bottom-0 border-t border-white/15 bg-[var(--ce-nav,#0b2a4a)] p-3 pb-[max(12px,env(safe-area-inset-bottom))]">
            <a href="{{ $ctaUrl }}" class="ce-nav-cta block rounded-full border-2 border-white bg-white px-5 py-3 text-center text-[13.5px] font-extrabold uppercase tracking-wide text-[var(--ce-nav,#0b2a4a)]">
                {{ $ctaLabel }}
            </a>
        </div>
    </div>
</header>