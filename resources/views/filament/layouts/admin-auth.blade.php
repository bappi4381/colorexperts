@php
    use Filament\Support\Enums\MaxWidth;

    $livewire ??= null;
@endphp

<x-filament-panels::layout.base :livewire="$livewire">
    @props([
        'after' => null,
        'heading' => null,
        'subheading' => null,
    ])

    <div class="ce-auth-layout fi-simple-layout">
        <aside class="ce-auth-aside" aria-label="Color Experts admin">
            <div class="ce-auth-aside-glow" aria-hidden="true">
                <span class="ce-auth-orb ce-auth-orb-a"></span>
                <span class="ce-auth-orb ce-auth-orb-b"></span>
                <span class="ce-auth-orb ce-auth-orb-c"></span>
                <span class="ce-auth-color-bar"></span>
            </div>

            <div class="ce-auth-aside-inner">
                <div class="ce-auth-aside-brand">
                    @include('filament.brand')
                </div>

                <div class="ce-auth-aside-copy">
                    <p class="ce-auth-eyebrow">Staff access</p>
                    <h1 class="ce-auth-title">Manage content, pricing, and client work in one place.</h1>
                    <p class="ce-auth-lead">
                        Secure console for Color Experts International — pages, services, quotes, and site settings.
                    </p>

                    <ul class="ce-auth-points">
                        <li>Division-aware content editing</li>
                        <li>Price plans linked to live pages</li>
                        <li>Quotes, orders, and media library</li>
                    </ul>
                </div>

                <p class="ce-auth-aside-foot">© {{ date('Y') }} Color Experts International</p>
            </div>
        </aside>

        <div class="ce-auth-panel fi-simple-main-ctn">
            @if (($hasTopbar ?? true) && filament()->auth()->check())
                <div class="absolute end-0 top-0 flex h-16 items-center gap-x-4 pe-4 md:pe-6 lg:pe-8">
                    <x-filament-panels::user-menu />
                </div>
            @endif

            <main
                @class([
                    'ce-auth-card fi-simple-main',
                    match ($maxWidth ??= (filament()->getSimplePageMaxContentWidth() ?? MaxWidth::Large)) {
                        MaxWidth::ExtraSmall, 'xs' => 'max-w-xs',
                        MaxWidth::Small, 'sm' => 'max-w-sm',
                        MaxWidth::Medium, 'md' => 'max-w-md',
                        MaxWidth::Large, 'lg' => 'max-w-lg',
                        MaxWidth::ExtraLarge, 'xl' => 'max-w-xl',
                        MaxWidth::TwoExtraLarge, '2xl' => 'max-w-2xl',
                        default => 'max-w-md',
                    },
                ])
            >
                {{ $slot }}
            </main>

            <p class="ce-auth-panel-note">Authorized staff only. Contact IT if you need access.</p>
        </div>
    </div>

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::FOOTER, scopes: $livewire?->getRenderHookScopes()) }}
</x-filament-panels::layout.base>
