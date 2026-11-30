@php
    $division = $division ?? null;
    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $introText = $data['intro_text'] ?? '';
@endphp

@if ($division && $division->has_quote)
    <x-block-section :data="$data" data-type="quote_form" class="block-quote-form">
        <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" :intro="$introText" />

        <div @class(['mt-10' => filled($eyebrow) || filled($sectionTitle) || filled($introText)])>
            @livewire('quote-form', ['division' => $division], key('quote-block-'.$division->id.'-'.($index ?? 0)))
        </div>
    </x-block-section>
@endif
