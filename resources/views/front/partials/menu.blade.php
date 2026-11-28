@php($variant = $variant ?? 'desktop')

<nav aria-label="Main" class="{{ $variant === 'desktop' ? 'py-2.5' : '' }}">
    @include('front.partials.menu-items', [
        'nodes' => $menu ?? [],
        'variant' => $variant,
        'depth' => 1,
    ])
</nav>
