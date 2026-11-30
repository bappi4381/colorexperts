@extends('front.layout')

@section('content')
    @php
        $blocks = $page->blocks ?? [];
        $hasHeroFirst = ($blocks[0]['type'] ?? null) === 'hero';
        $isPricingTemplate = $page->template === \App\Enums\PageTemplate::Pricing;
    @endphp

    <article @class(['pt-20 md:pt-24' => $isPricingTemplate && ! $hasHeroFirst])>
        @if ($isPricingTemplate)
            @include('front.templates.pricing', [
                'division' => $division,
                'page' => $page,
            ])
        @else
            @unless ($hasHeroFirst)
                <header class="ce-container {{ blank($blocks) ? 'pt-28' : 'pt-32' }} pb-10 md:pt-36">
                    <p class="ce-eyebrow">{{ $division->name }}</p>
                    <h1 class="mt-3 font-display text-4xl font-extrabold tracking-tight text-ink md:text-5xl">
                        {{ $page->title }}
                    </h1>
                    @if ($page->excerpt)
                        <p class="mt-4 max-w-2xl text-lg text-ink-soft">{{ $page->excerpt }}</p>
                    @endif
                </header>
            @endunless

            @foreach ($blocks as $index => $block)
                @php
                    $type = $block['type'] ?? null;
                    $data = $block['data'] ?? [];
                    $view = null;
                    $blockInstance = null;

                    if (is_string($type) && $type !== '') {
                        try {
                            $blockInstance = app(\App\Blocks\BlockRegistry::class)->get($type);
                            $view = $blockInstance->view();
                        } catch (\InvalidArgumentException) {
                            $view = null;
                        }
                    }

                    $isHidden = $blockInstance?->isHidden($data) ?? (bool) ($data['hidden'] ?? false);
                @endphp

                @if (! $isHidden && $view && view()->exists($view))
                    @include($view, [
                        'data' => $data,
                        'division' => $division,
                        'page' => $page,
                        'isFirst' => $index === 0,
                    ])
                @endif
            @endforeach

            @if (blank($blocks))
                <section class="ce-container pb-20">
                    <div class="rounded-2xl border border-line bg-white p-8 md:p-12">
                        <p class="ce-eyebrow">{{ $division->name }}</p>
                        <h2 class="mt-3 font-display text-3xl font-bold tracking-tight">Content coming soon</h2>
                        <p class="mt-3 max-w-xl text-ink-soft">
                            This page is published, but no blocks have been added yet. Open the admin panel to build the layout.
                        </p>
                    </div>
                </section>
            @endif
        @endif
    </article>
@endsection
