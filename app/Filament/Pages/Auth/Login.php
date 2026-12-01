<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    protected static string $layout = 'filament.layouts.admin-auth';

    protected static string $view = 'filament.pages.auth.login';

    public function getHeading(): string|Htmlable
    {
        return 'Sign in';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Use your staff email and password to open the admin console.';
    }

    public function hasLogo(): bool
    {
        return false;
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Work email')
            ->email()
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1])
            ->placeholder('you@colorexpertsbd.com')
            ->helperText('Use the email assigned by your office admin.');
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')
            ->label('Keep me signed in on this device')
            ->helperText('Only on trusted office computers.');
    }

    protected function getAuthenticateFormAction(): Action
    {
        return Action::make('authenticate')
            ->label('Sign in to admin')
            ->submit('authenticate');
    }
}
