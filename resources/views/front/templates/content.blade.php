<article>
    <x-page-header
        :division="$division"
        :title="$page->title"
        :excerpt="$page->excerpt"
    />

    <x-section>
        <div class="prose prose-slate mx-auto max-w-3xl">
            @include('front.partials.render-blocks', [
                'page' => $page,
                'division' => $division,
                'blocks' => $page->blocks ?? [],
            ])

            @if (blank($page->blocks ?? []))
                <p class="text-ink-soft">Content coming soon.</p>
            @endif
        </div>
    </x-section>
</article>
