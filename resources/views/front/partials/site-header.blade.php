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

    $ctaUrl = $division->primaryCtaUrl();
    $ctaLabel = $division->primaryCtaLabel();
    $topbarNodes = $topbarMenu ?? [];

    $menuData = [
        'nodes' => $menu ?? [],
        'depth' => 1,
        'currentPath' => $currentPath,
        'isHome' => $isHome,
        'activePageId' => isset($page) && is_object($page) ? ($page->id ?? null) : null,
        'division' => $division,
    ];
@endphp

<header class="ce-site-header border-b border-white/10 bg-[var(--ce-nav,#0b2a4a)] text-white shadow-md" data-site-header>
    <div class="mx-auto w-full max-w-[1440px] px-4 lg:px-6">
        <div class="ce-site-header-main flex h-[68px] items-center gap-4 min-[1241px]:h-[76px]">
            {{-- Logo --}}
            <a href="{{ url('/') }}" class="ce-site-logo flex shrink-0 items-center gap-2.5 whitespace-nowrap leading-tight">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="h-10 w-auto min-[1241px]:h-11">
                @else
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#fbbf24] text-[15px] font-bold text-[var(--ce-nav,#0b2a4a)]" aria-hidden="true">CE</span>
                    <span class="flex flex-col">
                        <span class="text-[16px] font-bold uppercase tracking-wide">{{ $companyName }}</span>
                        <span class="text-[12px] font-medium text-white/65">{{ $division->navTagline() }}</span>
                    </span>
                @endif
            </a>

            {{-- Desktop menu --}}
            <nav class="ce-primary-nav hidden min-w-0 flex-1 justify-center min-[1241px]:flex [&_a]:whitespace-nowrap [&>ul]:flex-nowrap" aria-label="Primary">
                @include('front.partials.menu-items', array_merge($menuData, [
                    'variant' => 'header',
                    'uploadUrl' => null,
                ]))
            </nav>

            {{-- Actions --}}
            <div class="ms-auto flex shrink-0 items-center gap-2.5">
                @if ($uploadUrl)
                    <a href="{{ $uploadUrl }}" aria-label="Upload Files" title="Upload Files"
                       class="hidden h-10 items-center gap-2 rounded-lg border border-white/30 px-3 text-[13px] font-semibold whitespace-nowrap transition hover:border-white hover:bg-white/10 min-[1241px]:inline-flex">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L7 9m5-5 5 5M4 20h16"/>
                        </svg>
                        <span class="hidden min-[1440px]:inline">Upload Files</span>
                    </a>
                @endif

                <a href="{{ $ctaUrl }}" class="ce-nav-cta hidden h-10 items-center whitespace-nowrap rounded-lg bg-[#fbbf24] px-4 text-[13px] font-bold text-[var(--ce-nav,#0b2a4a)] transition hover:bg-[#fcd34d] min-[1241px]:inline-flex">
                    {{ $ctaLabel }}
                </a>

                <button type="button" class="ce-nav-burger inline-flex items-center rounded-lg border border-white/40 px-3.5 py-2 text-sm font-bold min-[1241px]:hidden" data-nav-drawer-open aria-expanded="false" aria-controls="ce-nav-drawer">
                    Menu
                </button>
            </div>
        </div>
    </div>

    <div id="ce-mega-host" class="relative">
        @include('front.partials.menu-items', array_merge($menuData, ['variant' => 'mega-host']))
    </div>

    {{-- Mobile drawer --}}
    <div id="ce-nav-drawer" class="ce-nav-drawer fixed inset-0 z-[60] hidden overflow-auto bg-[var(--ce-nav,#0b2a4a)] p-4 pb-28 text-white min-[1241px]:hidden" data-nav-drawer role="dialog" aria-modal="true" aria-label="Menu">
        <div class="mb-4 flex items-center justify-between">
            <strong class="text-lg">Menu</strong>
            <button type="button" class="rounded-lg border border-white/40 px-3 py-2 text-sm font-bold" data-nav-drawer-close>Close</button>
        </div>

        @include('front.partials.menu-items', array_merge($menuData, [
            'variant' => 'drawer',
            'uploadUrl' => $uploadUrl,
            'videoHomeUrl' => \App\Models\Division::video()?->homeUrl(),
        ]))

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
            <a href="{{ $ctaUrl }}" class="ce-nav-cta block rounded-lg bg-[#fbbf24] px-5 py-3 text-center text-sm font-bold text-[var(--ce-nav,#0b2a4a)]">
                {{ $ctaLabel }}
            </a>
        </div>
    </div>
</header>