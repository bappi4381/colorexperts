@php
    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
@endphp

<x-block-section :data="$data" data-type="rich_text" class="block-rich-text">
    <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" class="mb-8" />

    <div class="prose prose-neutral max-w-3xl prose-headings:font-semibold prose-headings:tracking-tight prose-a:text-[color:var(--ce-accent)]">
        {!! $data['content'] ?? '' !!}
    </div>
</x-block-section>
