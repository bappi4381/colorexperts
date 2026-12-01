@php
    /** @var \App\Services\SettingsService $siteSettings */
    /** @var \App\Models\Division $division */

    $phoneUsa = $siteSettings->get('contact_phone_usa', null, $division);
    $phoneUae = $siteSettings->get('contact_phone_uae', null, $division);
    $email = $siteSettings->get('contact_email', null, $division);

    if (blank($phoneUsa) || blank($phoneUae) || blank($email)) {
        $phones = $siteSettings->get('phones', [], $division);
        $phones = is_array($phones) ? $phones : [];
        $emails = $siteSettings->get('emails', [], $division);
        $emails = is_array($emails) ? $emails : [];

        if (blank($phoneUsa) && isset($phones[0]['number'])) {
            $phoneUsa = $phones[0]['number'];
        }
        if (blank($phoneUae) && isset($phones[1]['number'])) {
            $phoneUae = $phones[1]['number'];
        }
        if (blank($email) && isset($emails[0]['email'])) {
            $email = $emails[0]['email'];
        }
    }

    $topbarNodes = $topbarMenu ?? [];
@endphp

<div class="ce-utility-bar text-[14px] text-white" style="background: linear-gradient(90deg, var(--ce-accent), color-mix(in srgb, var(--ce-accent) 35%, #14b8a6) 70%, #34d399);">
    <div class="ce-container flex min-h-11 flex-wrap items-center justify-between gap-x-4 gap-y-2 py-2">
        <div class="ce-strip-contacts flex flex-wrap items-center gap-x-5 gap-y-1">
            @if (filled($phoneUsa))
                <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $phoneUsa) }}" class="inline-flex items-center gap-1.5 hover:underline">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11 11 0 0 0 3.5.56 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.2.2 2.4.56 3.5a1 1 0 0 1-.25 1Z"/>
                    </svg>
                    <span><span class="font-semibold">USA:</span> {{ $phoneUsa }}</span>
                </a>
            @endif
            @if (filled($phoneUae))
                <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $phoneUae) }}" class="hidden items-center gap-1.5 hover:underline min-[641px]:inline-flex">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11 11 0 0 0 3.5.56 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.2.2 2.4.56 3.5a1 1 0 0 1-.25 1Z"/>
                    </svg>
                    <span><span class="font-semibold">UAE:</span> {{ $phoneUae }}</span>
                </a>
            @endif
            @if (filled($email))
                <a href="mailto:{{ $email }}" class="inline-flex items-center gap-1.5 hover:underline">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>
                    </svg>
                    <span>{{ $email }}</span>
                </a>
            @endif
        </div>

        @if ($topbarNodes !== [])
            <nav class="ce-strip-links hidden flex-wrap items-center gap-x-4 gap-y-1 min-[1241px]:flex" aria-label="Top strip">
                @foreach ($topbarNodes as $node)
                    @if (filled($node['url'] ?? null))
                        <a href="{{ $node['url'] }}" class="hover:underline">{{ $node['title'] }}</a>
                    @endif
                @endforeach
            </nav>
        @endif
    </div>
</div>