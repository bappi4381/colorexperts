@php
    use Illuminate\Support\Facades\Storage;
    $side = ($data['side'] ?? 'left') === 'right' ? 'md:flex-row-reverse' : 'md:flex-row';
@endphp

<section class="block block-image-text ce-container py-16 md:py-24" data-type="image_text">
    <div class="flex flex-col gap-10 {{ $side }} md:items-center md:gap-14">
        <div class="md:w-1/2">
            @if (! empty($data['image']))
                <img
                    src="{{ Storage::disk('public')->url($data['image']) }}"
                    alt=""
                    class="aspect-[4/3] w-full rounded-2xl object-cover"
                >
            @else
                <div class="aspect-[4/3] w-full rounded-2xl bg-paper-deep"></div>
            @endif
        </div>
        <div class="md:w-1/2">
            <div class="prose prose-neutral max-w-none prose-headings:font-display prose-headings:tracking-tight">
                {!! $data['text'] ?? '' !!}
            </div>
            @if (! empty($data['button_label']) && ! empty($data['button_url']))
                <a href="{{ $data['button_url'] }}" class="ce-btn-ink mt-6">{{ $data['button_label'] }}</a>
            @endif
        </div>
    </div>
</section>
