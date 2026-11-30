@php
    use App\Models\Division;

    $navDivisions = Division::navigation();
    $companyName = $siteSettings->get('company_name', 'Color Experts', $division) ?: 'Color Experts';
    $footerText = $siteSettings->get('footer_text', '', $division)
        ?: 'Color Experts International, Inc. is a photo manipulation and graphic design service provider with more than 30 years of experience in the image editing industry.';
    $phone = $siteSettings->primaryPhone($division);
    $email = $siteSettings->primaryEmail($division);
    $address = $siteSettings->address($division);
    $pricingUrl = $division->isIt() ? '#' : (blank($division->url_prefix) ? '/pricing-plan' : '/'.$division->url_prefix.'/pricing-plan');
@endphp

<footer class="bg-ink text-sm text-white/70">
    <div class="ce-container flex flex-wrap gap-x-12 gap-y-10 pb-8 pt-16">
        <div class="min-w-0 flex-[2_1_20rem]">
            <div class="flex items-center gap-2.5">
                <span
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-[15px] font-bold text-white"
                    style="background: var(--ce-accent)"
                    aria-hidden="true"
                >CE</span>
                <span class="text-[19px] font-bold text-white">{{ $companyName }}</span>
            </div>
            <p class="mt-4 max-w-md">{{ $footerText }}</p>
        </div>

        <div class="min-w-0 flex-[1_1_10rem]">
            <p class="mb-3.5 font-semibold text-white">Services</p>
            <nav class="flex flex-col gap-2" aria-label="Footer services">
                @foreach ($navDivisions as $navDivision)
                    <a href="{{ $navDivision->homeUrl() }}" class="hover:text-white">{{ $navDivision->name }}</a>
                @endforeach
                @unless ($division->isIt())
                    <a href="{{ $pricingUrl }}" class="hover:text-white">Pricing</a>
                @endunless
            </nav>
        </div>

        <div class="min-w-0 flex-[1_1_10rem]">
            <p class="mb-3.5 font-semibold text-white">Company</p>
            <nav class="flex flex-col gap-2" aria-label="Footer company">
                <a href="#" class="hover:text-white">About</a>
                <a href="#" class="hover:text-white">Portfolio</a>
                <a href="#" class="hover:text-white">Blog</a>
                <a href="#" class="hover:text-white">Career</a>
                <a href="#" class="hover:text-white">Contact</a>
            </nav>
        </div>

        <div class="min-w-0 flex-[1_1_15rem]">
            <p class="mb-3.5 font-semibold text-white">Contact</p>
            <div class="flex flex-col gap-2">
                @if ($phone)
                    <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="hover:text-white">{{ $phone }}</a>
                @endif
                @if ($email)
                    <a href="mailto:{{ $email }}" class="hover:text-white">{{ $email }}</a>
                @endif
                @if ($address)
                    <span>{{ $address }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="ce-container pb-8">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-t border-white/15 pt-5 text-[13px] text-white/50">
            <span>&copy; 2006-{{ date('Y') }} Color Experts International. All Rights Reserved.</span>
            <span class="flex gap-5">
                <a href="#" class="hover:text-white">Terms</a>
                <a href="#" class="hover:text-white">Privacy Policy</a>
            </span>
        </div>
    </div>
</footer>
