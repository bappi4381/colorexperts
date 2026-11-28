@php
    use Illuminate\Support\Facades\Storage;
    $columns = (int) ($data['columns'] ?? 3);
    $colsClass = match ($columns) {
        2 => 'md:grid-cols-2',
        4 => 'md:grid-cols-4',
        default => 'md:grid-cols-3',
    };
@endphp

<section class="block block-gallery ce-container py-16 md:py-24" data-type="gallery">
    <div class="grid grid-cols-1 gap-4 {{ $colsClass }}">
        @foreach ($data['images'] ?? [] as $image)
            @if (filled($image))
                <img src="{{ Storage::disk('public')->url($image) }}" alt="" class="aspect-[4/3] w-full rounded-xl object-cover">
            @endif
        @endforeach
    </div>
</section>
