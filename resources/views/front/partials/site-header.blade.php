@php
    use App\Models\Division;

    $navDivisions = Division::navigation();
    $logoUrl = $division->getFirstMediaUrl('logo') ?: null;
    $companyName = $siteSettings->get('company_name', 'Color Experts', $division) ?: 'Color Experts';
@endphp

<header class="ce-site-header sticky top-0 z-50 border-b border-line bg-white text-ink" data-site-header>
    <div class="ce-container flex flex-wrap items-center justify-between gap-x-8 gap-y-3 py-3.5">
        <a href="{{ $division->homeUrl() }}" class="flex items-center gap-2.5">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="h-9 w-auto">
            @else
                <span
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-[15px] font-bold text-white"
                    style="background: var(--ce-accent)"
                    aria-hidden="true"
                >CE</span>
                <span class="flex flex-col leading-tight">
                    <span class="text-[19px] font-bold tracking-[-0.01em]">Color Experts</span>
                    <span class="text-xs text-ink-soft">International, Inc.</span>
                </span>
            @endif
        </a>

        <nav class="hidden items-center gap-x-7 text-[15px] font-medium lg:flex" aria-label="Primary">
            @foreach ($navDivisions as $navDivision)
                @php $isActive = $navDivision->isActiveDivision($division); @endphp
                <a
                    href="{{ $navDivision->homeUrl() }}"
                    @if ($isActive) aria-current="page" @endif
                    @class([
                        'border-b-2 py-1.5 transition-[color] duration-[180ms]',
                        'border-[color:var(--ce-accent)] text-[color:var(--ce-accent)]' => $isActive,
                        'border-transparent text-ink-soft hover:text-ink' => ! $isActive,
                    ])
                >
                    {{ $navDivision->name }}
                </a>
            @endforeach

            @include('front.partials.menu-items', [
                'nodes' => $menu ?? [],
                'variant' => 'header',
                'depth' => 1,
            ])
        </nav>

        <div class="flex items-center gap-3">
            <a
                href="{{ $division->primaryCtaUrl() }}"
                class="ce-btn-primary hidden h-11 px-[22px] text-[15px] sm:inline-flex"
            >
                {{ $division->primaryCtaLabel() }}
            </a>

            <details class="relative lg:hidden">
                <summary class="list-none cursor-pointer rounded-md border border-line px-3 py-2 text-sm font-semibold text-ink">
                    Menu
                </summary>
                <div class="absolute end-0 z-50 mt-2 w-[min(100vw-2rem,20rem)] rounded-lg border border-line bg-white p-3 text-ink shadow-lg">
                    <div class="mb-3 space-y-1 border-b border-line pb-3">
                        <p class="px-2 text-xs font-semibold uppercase tracking-wide text-ink-soft">Divisions</p>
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

                    @include('front.partials.menu', ['menu' => $menu, 'variant' => 'mobile'])

                    <a href="{{ $division->primaryCtaUrl() }}" class="ce-btn-primary mt-3 w-full">
                        {{ $division->primaryCtaLabel() }}
                    </a>
                </div>
            </details>
        </div>
    </div>
</header>
