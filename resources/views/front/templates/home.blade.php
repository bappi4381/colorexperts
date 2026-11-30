@php
    $blocks = $page->blocks ?? [];
@endphp

<article>
    @include('front.partials.render-blocks', [
        'page' => $page,
        'division' => $division,
        'blocks' => $blocks,
    ])

    @if (blank($blocks))
        <x-section title="Content coming soon" :eyebrow="$division->name">
            <p class="max-w-xl text-ink-soft">
                This home page is published, but no blocks have been added yet.
            </p>
        </x-section>
    @endif
</article>
