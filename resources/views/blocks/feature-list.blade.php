@php
    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $introText = $data['intro_text'] ?? '';
    $features = $data['features'] ?? [];
@endphp

<x-block-section :data="$data" data-type="feature_list" class="block-feature-list">
    <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" :intro="$introText" />

    <ul @class([
        'grid list-none gap-8 p-0 md:grid-cols-2 lg:grid-cols-3',
        'mt-10' => filled($eyebrow) || filled($sectionTitle) || filled($introText),
    ])>
        @foreach ($features as $feature)
            <li class="ce-card flex flex-col gap-2.5 p-7">
                <span class="ce-icon-tile" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </span>
                <h3 class="text-lg font-semibold text-ink">{{ $feature['title'] ?? '' }}</h3>
                @if (! empty($feature['text']))
                    <p class="text-[15px] text-ink-soft">{{ $feature['text'] }}</p>
                @endif
            </li>
        @endforeach
    </ul>
</x-block-section>
