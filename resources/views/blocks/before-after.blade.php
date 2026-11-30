@php
    use Illuminate\Support\Facades\Storage;

    $title = $data['title'] ?? ($data['caption'] ?? 'Before / after');
    $caption = $data['caption'] ?? '';
    $link = $data['link'] ?? null;
    $displayStyle = ($data['display_style'] ?? 'side_by_side') === 'slider' ? 'slider' : 'side_by_side';
    $before = filled($data['before_image'] ?? null)
        ? Storage::disk('public')->url($data['before_image'])
        : null;
    $after = filled($data['after_image'] ?? null)
        ? Storage::disk('public')->url($data['after_image'])
        : null;
@endphp

<x-block-section :data="$data" data-type="before_after" class="block-before-after">
    <div class="mx-auto max-w-xl">
        <article class="ce-card overflow-hidden">
            <x-before-after-pair
                :before="$before"
                :after="$after"
                :title="$title"
                :variant="$displayStyle"
            />
            <div class="flex items-center justify-between gap-3 px-5 py-4">
                <div class="min-w-0">
                    @if (filled($data['title'] ?? null))
                        <strong class="block text-base font-semibold text-ink">{{ $data['title'] }}</strong>
                    @endif
                    @if (filled($caption) && ($data['title'] ?? null) !== $caption)
                        <p @class(['text-sm text-ink-soft', 'mt-1' => filled($data['title'] ?? null)])>{{ $caption }}</p>
                    @elseif (filled($caption) && blank($data['title'] ?? null))
                        <p class="text-sm text-ink-soft">{{ $caption }}</p>
                    @endif
                </div>
                @if (filled($link))
                    <a href="{{ $link }}" class="shrink-0 text-sm font-semibold whitespace-nowrap" style="color: var(--ce-accent);">
                        View service →
                    </a>
                @endif
            </div>
        </article>
    </div>
</x-block-section>
