<div class="ce-auth-form">
    <div class="ce-auth-mobile-brand">
        @include('filament.brand')
    </div>

    <x-filament-panels::page.simple>
        @if (filament()->hasRegistration())
            <x-slot name="subheading">
                {{ __('filament-panels::pages/auth/login.actions.register.before') }}

                {{ $this->registerAction }}
            </x-slot>
        @endif

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, scopes: $this->getRenderHookScopes()) }}

        <div class="ce-auth-form-stack">
            <x-filament-panels::form id="form" wire:submit="authenticate" class="ce-auth-fields">
                <div class="ce-auth-fields-block">
                    {{ $this->form }}
                </div>

                <div class="ce-auth-actions-block">
                    <x-filament-panels::form.actions
                        :actions="$this->getCachedFormActions()"
                        :full-width="$this->hasFullWidthFormActions()"
                    />
                </div>
            </x-filament-panels::form>
        </div>

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, scopes: $this->getRenderHookScopes()) }}
    </x-filament-panels::page.simple>
</div>
