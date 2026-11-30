@php
    use Illuminate\Support\Facades\Storage;

    $side = ($data['side'] ?? 'left') === 'right' ? 'md:flex-row-reverse' : 'md:flex-row';
    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
@endphp

<x-block-section :data="$data" data-type="image_text" class="block-image-text">
    <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" class="mb-10" />

    <div class="flex flex-col gap-10 {{ $side }} md:items-center md:gap-14">
        <div class="md:w-1/2">
            @if (! empty($data['image']))
                <img
                    src="{{ Storage::disk('public')->url($data['image']) }}"
                    alt="{{ filled($sectionTitle) ? $sectionTitle : ($page->title ?? 'Section image') }}"
                    class="aspect-[4/3] w-full rounded-lg object-cover"
                    loading="lazy"
                >
            @else
                <div class="flex aspect-[4/3] w-full items-center justify-center rounded-lg border border-dashed border-line bg-paper text-sm text-ink-soft">
                    [Image]
                </div>
            @endif
        </div>
        <div class="md:w-1/2">
            <div class="prose prose-neutral max-w-none prose-headings:font-semibold prose-headings:tracking-tight prose-a:text-[color:var(--ce-accent)]">
                {!! $data['text'] ?? '' !!}
            </div>
            @if (! empty($data['button_label']) && ! empty($data['button_url']))
                <a href="{{ $data['button_url'] }}" class="ce-btn-primary mt-6">{{ $data['button_label'] }}</a>
            @endif
        </div>
    </div>
</x-block-section>
