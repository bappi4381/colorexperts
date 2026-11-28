@php
    use App\Models\Client;
    use Illuminate\Support\Facades\Storage;

    $legacyImages = $data['images'] ?? ($data['logos'] ?? []);
    $sectionTitle = $data['section_title'] ?? '';
    $subtext = $data['subtext'] ?? '';

    if (array_key_exists('source', $data) || array_key_exists('division_filter', $data)) {
        $query = Client::query()->active()->orderBy('sort_order')->orderBy('name');
        $divisionFilter = $data['division_filter'] ?? null;

        if (filled($divisionFilter)) {
            $query->forDivisionOrShared((int) $divisionFilter);
        }

        if (filled($data['max_count'] ?? null)) {
            $query->limit((int) $data['max_count']);
        }

        $clients = $query->get();
    } else {
        $clients = collect();
    }
@endphp

<section class="block block-clients-logos border-y border-line bg-white py-12 md:py-16" data-type="clients_logos">
    <div class="ce-container">
        @if (filled($sectionTitle))
            <h2 class="mb-3 text-center font-display text-2xl font-extrabold tracking-tight md:text-3xl">{{ $sectionTitle }}</h2>
        @endif
        @if (filled($subtext))
            <p class="mb-8 text-center text-ink-soft">{{ $subtext }}</p>
        @endif

        <div class="flex flex-wrap items-center justify-center gap-x-10 gap-y-8 opacity-80">
            @forelse ($clients as $client)
                @php($logo = $client->getFirstMediaUrl('logo'))
                @if ($logo)
                    @if ($client->url)
                        <a href="{{ $client->url }}" target="_blank" rel="noopener noreferrer">
                            <img src="{{ $logo }}" alt="{{ $client->name }}" class="h-8 w-auto object-contain md:h-10">
                        </a>
                    @else
                        <img src="{{ $logo }}" alt="{{ $client->name }}" class="h-8 w-auto object-contain md:h-10">
                    @endif
                @else
                    <span class="text-sm font-semibold text-ink-soft">{{ $client->name }}</span>
                @endif
            @empty
                @foreach ($legacyImages as $logo)
                    @if (filled($logo))
                        <img src="{{ Storage::disk('public')->url($logo) }}" alt="" class="h-8 w-auto object-contain md:h-10">
                    @endif
                @endforeach
            @endforelse
        </div>
    </div>
</section>
