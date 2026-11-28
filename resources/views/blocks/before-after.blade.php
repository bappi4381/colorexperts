@php
    use Illuminate\Support\Facades\Storage;
@endphp

<section class="block block-before-after ce-container py-16 md:py-24" data-type="before_after">
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            @if (! empty($data['before_image']))
                <img src="{{ Storage::disk('public')->url($data['before_image']) }}" alt="Before" class="aspect-[4/3] w-full rounded-2xl object-cover">
            @endif
            <p class="mt-3 text-xs font-semibold uppercase tracking-[0.16em] text-ink-soft">Before</p>
        </div>
        <div>
            @if (! empty($data['after_image']))
                <img src="{{ Storage::disk('public')->url($data['after_image']) }}" alt="After" class="aspect-[4/3] w-full rounded-2xl object-cover">
            @endif
            <p class="mt-3 text-xs font-semibold uppercase tracking-[0.16em] text-ink-soft">After</p>
        </div>
    </div>
    @if (! empty($data['caption']))
        <p class="mt-6 max-w-2xl text-sm text-ink-soft">{{ $data['caption'] }}</p>
    @endif
</section>
