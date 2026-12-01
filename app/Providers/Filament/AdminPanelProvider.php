<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Livewire\DivisionSwitcher;
use Filament\Actions\Action as PanelAction;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\ActionSize;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Livewire\Livewire;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('Color Experts')
            ->brandLogo(fn (): HtmlString => new HtmlString(view('filament.brand')->render()))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.ico'))
            ->font('Inter')
            ->colors([
                'primary' => Color::hex('#2563EB'),
                'gray' => Color::Slate,
            ])
            ->spa()
            ->unsavedChangesAlerts()
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('15rem')
            ->collapsedSidebarWidth('4.25rem')
            ->maxContentWidth(MaxWidth::Full)
            ->darkMode(false)
            ->theme(asset('css/filament/admin/theme.css').'?v='.filemtime(public_path('css/filament/admin/theme.css')))
            ->globalSearch(true)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->navigationGroups([
                NavigationGroup::make('Dashboard'),
                NavigationGroup::make('Content')->icon('heroicon-o-rectangle-stack'),
                NavigationGroup::make('Library')->icon('heroicon-o-book-open'),
                NavigationGroup::make('Navigation')->icon('heroicon-o-bars-3'),
                NavigationGroup::make('Site')->icon('heroicon-o-globe-alt'),
                NavigationGroup::make('Users')->icon('heroicon-o-users'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): string => '<link rel="stylesheet" href="'.e(asset('css/filament/admin/ce-office.css').'?v='.filemtime(public_path('css/filament/admin/ce-office.css'))).'" data-navigate-track />',
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn (): string => Blade::render('@livewire(\'division-switcher\')'),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    public function boot(): void
    {
        Livewire::component('division-switcher', DivisionSwitcher::class);

        Table::configureUsing(function (Table $table): void {
            $table
                ->defaultPaginationPageOption(25)
                ->paginationPageOptions([25, 50, 100])
                ->striped(false)
                ->filtersLayout(FiltersLayout::Dropdown);
        });

        TableAction::configureUsing(function (TableAction $action): void {
            $action
                ->iconButton()
                ->size(ActionSize::Small);
        });

        PanelAction::configureUsing(function (PanelAction $action): void {
            $action->size(ActionSize::Small);
        });

        Section::configureUsing(function (Section $section): void {
            $section
                ->compact()
                ->columns([
                    'default' => 1,
                    'lg' => 2,
                ]);
        });

        Form::configureUsing(function (Form $form): void {
            $form->columns([
                'default' => 1,
                'lg' => 2,
            ]);
        });
    }
}
