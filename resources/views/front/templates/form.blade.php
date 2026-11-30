@php
    $blocks = $page->blocks ?? [];
    $faqBlocks = collect($blocks)->filter(fn ($block) => ($block['type'] ?? null) === 'faq')->values()->all();
    $otherBlocks = collect($blocks)->reject(fn ($block) => in_array($block['type'] ?? null, ['faq', 'quote_form'], true))->values()->all();
@endphp

<article>
    <x-page-header
        :division="$division"
        :title="$page->title"
        :excerpt="$page->excerpt"
    />

    <x-section :alt="true">
        @if ($division->has_quote)
            @livewire('quote-form', ['division' => $division], key('template-quote-'.$division->id.'-'.$page->id))
        @else
            <x-form-card :title="$page->title">
                <p class="text-ink-soft">
                    Use the contact details below or email us — a contact form will live here next.
                </p>
                <div class="mt-6">
                    <a href="mailto:{{ app(\App\Services\SettingsService::class)->primaryEmail($division) ?? 'info@colorexpertsbd.com' }}" class="ce-btn-primary">
                        Contact Us
                    </a>
                </div>
            </x-form-card>
        @endif
    </x-section>

    @include('front.partials.render-blocks', [
        'page' => $page,
        'division' => $division,
        'blocks' => $otherBlocks,
    ])

    @if ($faqBlocks !== [])
        @include('front.partials.render-blocks', [
            'page' => $page,
            'division' => $division,
            'blocks' => $faqBlocks,
        ])
    @else
        <x-section eyebrow="FAQ" title="Useful instructions">
            <div class="mx-auto max-w-3xl divide-y divide-line border-y border-line">
                <details class="group py-5">
                    <summary class="cursor-pointer list-none text-lg font-semibold tracking-tight text-ink">
                        How long until we reply?
                    </summary>
                    <div class="mt-3 text-[15px] leading-relaxed text-ink-soft">
                        We usually reply within the timeframe shown under the form.
                    </div>
                </details>
            </div>
        </x-section>
    @endif
</article>
