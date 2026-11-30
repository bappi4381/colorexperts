@props([
    'plan' => null,
    'category' => null,
    'division' => null,
    'rollupOnly' => false,
    'freeTrialLabel' => 'Free Trial',
    'contactLabel' => 'Contact Us',
    'quoteLabel' => 'Get a Quote',
])

@php
    use App\Enums\PricingButtonMode;
    use App\Models\PricingPlan;

    /** @var PricingPlan $resolved */
    $resolved = $plan ?? $category;

    $title = $resolved->title();
    $startsFrom = $resolved->startsFrom();
    $unit = $resolved->unit_label ?: 'per image';
    $before = $resolved->getFirstMediaUrl('before') ?: null;
    $after = $resolved->getFirstMediaUrl('after') ?: null;
    $items = $rollupOnly ? collect() : $resolved->items;
    $quoteUrl = $division?->primaryCtaUrl() ?? '/get-a-quote';
    $isContactMode = $resolved->button_mode === PricingButtonMode::ContactAndQuote;
    $secondaryLabel = $isContactMode ? $contactLabel : $freeTrialLabel;
    $secondaryUrl = $isContactMode ? ($division?->primaryCtaUrl() ?? '/contact') : '#';

    $formatMoney = static function (?string $amount): ?string {
        if ($amount === null || $amount === '') {
            return null;
        }

        return '$'.number_format((float) $amount, 2, '.', '');
    };

    $startsFromLabel = $formatMoney($startsFrom);
@endphp

<article {{ $attributes->class(['ce-card flex flex-col overflow-hidden']) }}>
    @if ($before || $after)
        <x-before-after-pair
            :before="$before"
            :after="$after"
            :title="$title"
            variant="side_by_side"
        />
    @endif

    <div class="flex flex-1 flex-col p-7">
        <h3 class="text-lg font-semibold text-ink">{{ $title }}</h3>

        @if ($startsFromLabel)
            <p class="mt-1 text-sm text-ink-soft">
                Starts from
                <strong class="text-xl font-semibold" style="color: var(--ce-accent);">{{ $startsFromLabel }}</strong>
                {{ $unit }}
            </p>
        @endif

        @if ($items->isNotEmpty())
            <div class="mt-4 flex-1 text-[15px]">
                @foreach ($items as $item)
                    <div @class([
                        'flex justify-between gap-3 border-t border-line py-2.5',
                        'border-b border-line' => $loop->last,
                        'bg-paper/60 -mx-2 px-2' => $item->is_highlighted,
                    ])>
                        <span class="text-ink">{{ $item->label }}</span>
                        <strong class="shrink-0 text-ink">{{ $formatMoney((string) $item->price) }}</strong>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-5 flex flex-wrap gap-2.5">
            <a href="{{ $secondaryUrl }}" class="ce-btn-outline min-h-11 flex-1 basis-[7.5rem]">
                {{ $secondaryLabel }}
            </a>
            <a href="{{ $quoteUrl }}" class="ce-btn-primary min-h-11 flex-1 basis-[7.5rem]">
                {{ $quoteLabel }}
            </a>
        </div>
    </div>
</article>
