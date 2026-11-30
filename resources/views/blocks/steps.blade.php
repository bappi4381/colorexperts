@php
    use Illuminate\Support\Facades\Storage;

    $items = $data['items'] ?? $data['steps'] ?? [];
    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $introText = $data['intro_text'] ?? '';
@endphp

<x-block-section :data="$data" data-type="steps" class="block-steps">
    <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" :intro="$introText" />

    <ol @class(['mt-10' => filled($eyebrow) || filled($sectionTitle) || filled($introText), 'grid list-none gap-8 p-0 md:grid-cols-3'])>
        @foreach ($items as $index => $step)
            <li class="flex gap-4">
                <span class="ce-icon-tile-circle" aria-hidden="true">
                    @if (! empty($step['icon_image']))
                        <img src="{{ Storage::disk('public')->url($step['icon_image']) }}" alt="{{ $step['title'] ?? 'Step '.($index + 1) }}" class="h-5 w-5 object-contain brightness-0 invert">
                    @else
                        <span class="text-sm font-bold">{{ $index + 1 }}</span>
                    @endif
                </span>
                <div class="min-w-0">
                    <h3 class="text-lg font-semibold text-ink">
                        {{ $index + 1 }}. {{ $step['title'] ?? '' }}
                    </h3>
                    @if (! empty($step['text']))
                        <p class="mt-1.5 text-[15px] text-ink-soft">{{ $step['text'] }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</x-block-section>
