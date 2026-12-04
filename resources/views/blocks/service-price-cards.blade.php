@php
    use App\Services\PricingService;

    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $intro = $data['intro_text'] ?? '';
    $layout = $data['layout'] ?? 'carousel';
    $maxRows = (int) ($data['max_rows'] ?? 4);
    $showSamples = (bool) ($data['show_samples'] ?? true);
    $pageIds = array_map('intval', (array) ($data['page_ids'] ?? []));
    $pages = app(PricingService::class)->resolveServiceCardPages($pageIds);
    $carouselId = 'spc-'.substr(md5(implode('-', $pageIds).($page->id ?? '0')), 0, 10);
@endphp

@if (! ($division?->isIt() ?? false) && $pages->isNotEmpty())
    <x-block-section :data="$data" data-type="service_price_cards" class="block-service-price-cards">
        <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" :intro="$intro" />

        @if ($layout === 'carousel')
            <div
                @class(['ce-service-price-carousel mt-10' => true])
                data-service-price-carousel
                id="{{ $carouselId }}"
                tabindex="0"
                role="region"
                aria-roledescription="carousel"
                aria-label="{{ $sectionTitle ?: 'Service pricing' }}"
            >
                <div class="ce-service-price-carousel__track" data-spc-track>
                    @foreach ($pages as $servicePage)
                        <div class="ce-service-price-carousel__slide" data-spc-slide>
                            <x-service-price-card
                                :page="$servicePage"
                                :division="$division ?? null"
                                :max-rows="$maxRows"
                                :show-samples="$showSamples"
                                :accent-index="$loop->iteration"
                            />
                        </div>
                    @endforeach
                </div>

                <div class="ce-service-price-carousel__controls mt-5 flex items-center justify-center gap-3">
                    <button type="button" class="ce-service-price-carousel__nav" data-spc-prev aria-label="Previous services">
                        ‹
                    </button>
                    <div class="flex items-center gap-2" data-spc-dots></div>
                    <button type="button" class="ce-service-price-carousel__nav" data-spc-next aria-label="Next services">
                        ›
                    </button>
                </div>
            </div>
        @else
            <div @class([
                'mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3',
            ])>
                @foreach ($pages as $servicePage)
                    <x-service-price-card
                        :page="$servicePage"
                        :division="$division ?? null"
                        :max-rows="$maxRows"
                        :show-samples="$showSamples"
                        :accent-index="$loop->iteration"
                    />
                @endforeach
            </div>
        @endif
    </x-block-section>
@endif
