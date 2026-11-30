@php
    use App\Models\Client;
    use Illuminate\Support\Facades\Storage;

    $legacyImages = $data['images'] ?? ($data['logos'] ?? []);
    $sectionTitle = $data['section_title'] ?? '';
    $subtext = $data['subtext'] ?? '';
    $label = filled($sectionTitle) ? $sectionTitle : (filled($subtext) ? $subtext : 'Trusted by e-commerce brands worldwide');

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

<x-block-section :data="$data" :compact="true" data-type="clients_logos" class="block-clients-logos">
    <p class="text-center text-[13px] font-semibold uppercase tracking-[0.12em] text-ink-soft">
        {{ $label }}
    </p>

    <div class="mt-5 flex flex-wrap items-center justify-center gap-x-10 gap-y-4">
        @forelse ($clients as $client)
            @php($logo = $client->getFirstMediaUrl('logo'))
            @if ($logo)
                @if ($client->url)
                    <a href="{{ $client->url }}" target="_blank" rel="noopener noreferrer" class="opacity-70 grayscale transition hover:opacity-100 hover:grayscale-0">
                        <img src="{{ $logo }}" alt="{{ $client->name }}" class="h-8 w-auto object-contain md:h-10" loading="lazy">
                    </a>
                @else
                    <span class="opacity-70 grayscale">
                        <img src="{{ $logo }}" alt="{{ $client->name }}" class="h-8 w-auto object-contain md:h-10" loading="lazy">
                    </span>
                @endif
            @else
                <span class="rounded-md border border-dashed border-ink-soft/40 px-3 py-2 text-xs text-ink-soft">{{ $client->name }}</span>
            @endif
        @empty
            @forelse ($legacyImages as $logo)
                @if (filled($logo))
                    <span class="opacity-70 grayscale">
                        <img src="{{ Storage::disk('public')->url($logo) }}" alt="Client logo" class="h-8 w-auto object-contain md:h-10" loading="lazy">
                    </span>
                @endif
            @empty
                @foreach (range(1, 5) as $placeholder)
                    <span class="flex h-10 w-[120px] items-center justify-center rounded-md border border-dashed border-ink-soft/40 text-xs text-ink-soft">[Client logo]</span>
                @endforeach
            @endforelse
        @endforelse
    </div>
</x-block-section>
