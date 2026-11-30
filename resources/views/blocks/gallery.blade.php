@php
    use Illuminate\Support\Facades\Storage;

    $columns = (int) ($data['columns'] ?? 3);
    $colsClass = match ($columns) {
        2 => 'md:grid-cols-2',
        4 => 'md:grid-cols-4',
        default => 'md:grid-cols-3',
    };
    $images = collect($data['images'] ?? [])->filter(fn ($image): bool => filled($image))->values();
@endphp

<x-block-section :data="$data" data-type="gallery" class="block-gallery">
    <div class="grid grid-cols-1 gap-4 {{ $colsClass }}">
        @forelse ($images as $index => $image)
            <img
                src="{{ Storage::disk('public')->url($image) }}"
                alt="Gallery image {{ $index + 1 }}"
                class="aspect-[4/3] w-full rounded-lg object-cover"
                loading="lazy"
            >
        @empty
            <div class="col-span-full flex aspect-[4/3] items-center justify-center rounded-lg border border-dashed border-line bg-paper text-sm text-ink-soft">
                [Gallery images]
            </div>
        @endforelse
    </div>
</x-block-section>
