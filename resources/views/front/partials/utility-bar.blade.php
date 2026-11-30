@php
    /** @var \App\Services\SettingsService $siteSettings */
    $phone = $siteSettings->primaryPhone($division);
    $email = $siteSettings->primaryEmail($division);
@endphp

<div class="bg-ink text-[13px] text-white/70">
    <div class="ce-container flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-2.5">
        <div class="flex flex-wrap gap-x-6 gap-y-1">
            @if ($phone)
                <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="hover:text-white">{{ $phone }}</a>
            @endif
            @if ($email)
                <a href="mailto:{{ $email }}" class="hover:text-white">{{ $email }}</a>
            @endif
        </div>
        <div class="flex flex-wrap gap-x-6 gap-y-1">
            @if ($division->has_payment)
                <a
                    href="{{ blank($division->url_prefix) ? route('front.upload-files') : route('front.division.upload-files', ['prefix' => $division->url_prefix]) }}"
                    class="hover:text-white"
                >Upload Files</a>
                <a
                    href="{{ blank($division->url_prefix) ? route('front.payment') : route('front.division.payment', ['prefix' => $division->url_prefix]) }}"
                    class="hover:text-white"
                >Payment</a>
            @endif
            <a href="{{ $division->blogUrl() }}" class="hover:text-white">Blog</a>
        </div>
    </div>
</div>
