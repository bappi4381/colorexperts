@php
    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $introText = $data['intro_text'] ?? '';
    $items = $data['items'] ?? ($data['faqs'] ?? []);
@endphp

<x-block-section :data="$data" data-type="faq" class="block-faq">
    <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" :intro="$introText" />

    <div @class([
        'mx-auto max-w-3xl divide-y divide-line border-y border-line',
        'mt-10' => filled($eyebrow) || filled($sectionTitle) || filled($introText),
    ])>
        @foreach ($items as $item)
            <details class="group py-5">
                <summary class="cursor-pointer list-none text-lg font-semibold tracking-tight text-ink">
                    {{ $item['question'] ?? '' }}
                </summary>
                <div class="mt-3 text-[15px] leading-relaxed text-ink-soft">
                    {!! $item['answer'] ?? '' !!}
                </div>
            </details>
        @endforeach
    </div>
</x-block-section>
