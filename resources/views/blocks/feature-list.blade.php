<section class="block block-feature-list border-y border-line bg-white py-16 md:py-24" data-type="feature_list">
    <div class="ce-container">
        <ul class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($data['features'] ?? [] as $feature)
                <li class="border-t border-line pt-5">
                    <h3 class="font-display text-xl font-bold tracking-tight text-ink">{{ $feature['title'] ?? '' }}</h3>
                    @if (! empty($feature['text']))
                        <p class="mt-3 text-sm leading-relaxed text-ink-soft">{{ $feature['text'] }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
