<section class="block block-faq ce-container py-16 md:py-24" data-type="faq">
    <div class="mx-auto max-w-3xl divide-y divide-line border-y border-line">
        @foreach ($data['items'] ?? ($data['faqs'] ?? []) as $item)
            <details class="group py-5">
                <summary class="cursor-pointer list-none font-display text-lg font-bold tracking-tight text-ink">
                    {{ $item['question'] ?? '' }}
                </summary>
                <div class="mt-3 text-sm leading-relaxed text-ink-soft">
                    {!! $item['answer'] ?? '' !!}
                </div>
            </details>
        @endforeach
    </div>
</section>
