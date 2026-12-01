@php
    /** @var \App\Services\SettingsService $siteSettings */
    /** @var \App\Models\Division $division */

    $phones = $siteSettings->get('phones', [], $division);
    $phones = is_array($phones) ? $phones : [];
    $emails = $siteSettings->get('emails', [], $division);
    $emails = is_array($emails) ? $emails : [];

    $aboutPath = match ($division->slug ?? null) {
        'video' => '/video/about/',
        'it' => '/it/about/',
        default => '/about/',
    };

    $contactUrl = blank($division->url_prefix)
        ? route('front.contact')
        : route('front.division.contact', ['prefix' => $division->url_prefix]);

    $utilityLinks = [
        ['label' => 'Portfolio', 'url' => $division->portfolioUrl()],
        ['label' => 'Blog', 'url' => $division->blogUrl()],
        ['label' => 'About Us', 'url' => $aboutPath],
        ['label' => 'Contact Us', 'url' => $contactUrl],
    ];

    if ($division->has_payment) {
        $utilityLinks[] = [
            'label' => 'Payment',
            'url' => blank($division->url_prefix)
                ? route('front.payment')
                : route('front.division.payment', ['prefix' => $division->url_prefix]),
        ];
    }
@endphp

<div class="ce-utility-bar text-[13px] text-white">
    <div class="ce-container flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-2.5">
        <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
            @foreach ($phones as $phone)
                @php
                    $number = is_array($phone) ? ($phone['number'] ?? null) : null;
                    $label = is_array($phone) ? ($phone['label'] ?? null) : null;
                @endphp
                @continue(blank($number))
                <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $number) }}" class="inline-flex items-center gap-1.5 text-white/95 hover:text-white">
                    <svg class="h-3.5 w-3.5 shrink-0 opacity-90" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M2.003 5.884A17.91 17.91 0 0 0 9.116 13a17.91 17.91 0 0 0 7.112 7.113l2.24-2.24a1.25 1.25 0 0 0-.3-2.01l-3.05-1.22a1.25 1.25 0 0 0-1.36.34l-1.2 1.2a13.69 13.69 0 0 1-5.4-5.4l1.2-1.2a1.25 1.25 0 0 0 .34-1.36L7.48 2.93a1.25 1.25 0 0 0-2.01-.3l-3.466 2.254Z" />
                    </svg>
                    <span>
                        @if (filled($label))
                            <span class="font-semibold">{{ $label }}:</span>
                        @endif
                        {{ $number }}
                    </span>
                </a>
            @endforeach

            @foreach ($emails as $emailRow)
                @php $email = is_array($emailRow) ? ($emailRow['email'] ?? null) : null; @endphp
                @continue(blank($email))
                <a href="mailto:{{ $email }}" class="inline-flex items-center gap-1.5 text-white/95 hover:text-white">
                    <svg class="h-3.5 w-3.5 shrink-0 opacity-90" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M3 4a2 2 0 0 0-2 2v.34l9 5.4 9-5.4V6a2 2 0 0 0-2-2H3Zm16 4.08-8.45 5.07a1 1 0 0 1-1.1 0L1 8.08V14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.08Z" />
                    </svg>
                    <span>{{ $email }}</span>
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
            @foreach ($utilityLinks as $link)
                <a href="{{ $link['url'] }}" class="text-white/95 hover:text-white">{{ $link['label'] }}</a>
            @endforeach
        </div>
    </div>
</div>
