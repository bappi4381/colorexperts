@php
    use App\Models\Division;

    $navDivisions = Division::navigation();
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
@endphp

<header class="ce-site-header relative border-b border-line bg-white text-ink" data-site-header>
    <div class="ce-container flex flex-wrap items-center justify-between gap-x-5 gap-y-3 py-3.5 lg:py-4">
        <a href="{{ $division->homeUrl() }}" class="flex min-w-0 items-center gap-2.5">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="h-10 w-auto">
            @else
                <span
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-[15px] font-bold text-white"
                    style="background: var(--ce-accent)"
                    aria-hidden="true"
                >CE</span>
                <span class="flex min-w-0 flex-col leading-tight">
                    <span class="truncate text-[17px] font-bold tracking-[-0.01em] sm:text-[19px]">{{ $companyName }}</span>
                    <span class="text-xs text-ink-soft">{{ $division->navTagline() }}</span>
                </span>
            @endif
        </a>

        {{-- Primary nav: this division's Menu Builder tree only --}}
        <nav class="hidden items-center gap-x-0.5 text-[13px] font-semibold tracking-[0.03em] uppercase lg:flex" aria-label="Primary">
            @include('front.partials.menu-items', [
                'nodes' => $menu ?? [],
                'variant' => 'header',
                'depth' => 1,
                'currentPath' => $currentPath,
                'isHome' => $isHome,
                'activePageId' => isset($page) && is_object($page) ? ($page->id ?? null) : null,
            ])
        </nav>

        <div class="flex items-center gap-2 sm:gap-3">
            <nav class="ce-division-switch hidden md:inline-flex" aria-label="Divisions">
                @foreach ($navDivisions as $navDivision)
                    @php $isActive = $navDivision->isActiveDivision($division); @endphp
                    <a
                        href="{{ $navDivision->homeUrl() }}"
                        @if ($isActive) aria-current="page" @endif
                        @class(['is-active' => $isActive])
                    >
                        {{ $navDivision->name }}
                    </a>
                @endforeach
            </nav>

            @if ($uploadUrl)
                <a href="{{ $uploadUrl }}" class="ce-btn-nav-upload hidden xl:inline-flex">
                    Upload Files
                </a>
            @endif

            <a href="{{ $division->primaryCtaUrl() }}" class="ce-btn-nav-quote hidden sm:inline-flex">
                {{ $division->primaryCtaLabel() }}
            </a>

            <details class="relative lg:hidden">
                <summary class="list-none cursor-pointer rounded-md border border-line px-3 py-2 text-sm font-semibold text-ink">
                    Menu
                </summary>
                <div class="absolute end-0 z-50 mt-2 w-[min(100vw-2rem,22rem)] rounded-xl border border-line bg-white p-3 text-ink shadow-xl">
                    <div class="mb-3 space-y-1 border-b border-line pb-3">
                        <p class="px-2 text-xs font-semibold uppercase tracking-wide text-ink-soft">Switch division</p>
                        @foreach ($navDivisions as $navDivision)
                            @php $isActive = $navDivision->isActiveDivision($division); @endphp
                            <a
                                href="{{ $navDivision->homeUrl() }}"
                                @if ($isActive) aria-current="page" @endif
                                class="block rounded-md px-2 py-2 text-sm {{ $isActive ? 'bg-paper font-semibold' : 'hover:bg-paper' }}"
                                @if ($isActive) style="color: var(--ce-accent)" @endif
                            >
                                {{ $navDivision->name }}
                            </a>
                        @endforeach
                    </div>

                    @include('front.partials.menu-items', [
                        'nodes' => $menu ?? [],
                        'variant' => 'mobile',
                        'depth' => 1,
                        'currentPath' => $currentPath,
                        'isHome' => $isHome,
                        'activePageId' => isset($page) && is_object($page) ? ($page->id ?? null) : null,
                    ])

                    <div class="mt-3 flex flex-col gap-2">
                        @if ($uploadUrl)
                            <a href="{{ $uploadUrl }}" class="ce-btn-nav-upload w-full">Upload Files</a>
                        @endif
                        <a href="{{ $division->primaryCtaUrl() }}" class="ce-btn-nav-quote w-full">
                            {{ $division->primaryCtaLabel() }}
                        </a>
                    </div>
                </div>
            </details>
        </div>
    </div>
</header>
