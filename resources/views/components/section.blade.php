@props([
    'alt' => false,
    'eyebrow' => null,
    'title' => null,
    'intro' => null,
    'contain' => true,
])

<section {{ $attributes->class([$alt ? 'ce-section-alt' : 'ce-section bg-white']) }}>
    @if ($contain)
        <div class="ce-container">
            <x-section-header :eyebrow="$eyebrow" :title="$title" :intro="$intro" />
            <div @class(['mt-10' => filled($eyebrow) || filled($title) || filled($intro)])>
                {{ $slot }}
            </div>
        </div>
    @else
        <x-section-header :eyebrow="$eyebrow" :title="$title" :intro="$intro" class="ce-container" />
        {{ $slot }}
    @endif
</section>
