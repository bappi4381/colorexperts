@props([
    'data' => [],
    'compact' => false,
    'forceAccent' => false,
    'contain' => true,
])

@php
    $background = $data['background'] ?? 'white';
    $spacing = $data['spacing'] ?? 'normal';
    $custom = $data['custom_background_color'] ?? null;

    $tone = match (true) {
        $forceAccent || in_array($background, ['brand_dark', 'accent'], true) => 'accent',
        in_array($background, ['light_gray', 'grey', 'gray', 'paper'], true) => 'paper',
        $background === 'custom' && filled($custom) => 'custom',
        default => 'white',
    };

    $padClass = match ($spacing) {
        'small' => 'py-12',
        'large' => 'py-24',
        default => $compact ? 'ce-section-compact' : null,
    };

    $classes = match ($tone) {
        'paper' => 'block ce-section-alt',
        'accent' => 'block ce-section bg-[var(--ce-accent)] text-white',
        'custom' => 'block ce-section',
        default => 'block ce-section bg-white',
    };

    if ($padClass !== null) {
        $classes .= ' '.$padClass;
    }
@endphp

<section
    {{ $attributes->class($classes) }}
    @if ($tone === 'custom') style="background-color: {{ $custom }};" @endif
>
    @if ($contain)
        <div class="ce-container">
            {{ $slot }}
        </div>
    @else
        {{ $slot }}
    @endif
</section>
