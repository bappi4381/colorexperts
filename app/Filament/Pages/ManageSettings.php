<?php

namespace App\Filament\Pages;

use App\Models\Division;
use App\Models\Setting;
use App\Services\SettingsService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;

/**
 * @property Form $form
 */
class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Site';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Settings';

    protected static string $view = 'filament.pages.manage-settings';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Gate::allows('manage', Setting::class);
    }

    public function mount(): void
    {
        $this->fillFormFromSettings();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\View::make('filament.components.division-banner')
                    ->columnSpanFull(),
                Forms\Components\Section::make('Scope')
                    ->schema([
                        Forms\Components\Toggle::make('use_division_overrides')
                            ->label('Use division overrides')
                            ->live()
                            ->afterStateUpdated(fn () => $this->fillFormFromSettings()),
                        Forms\Components\Select::make('division_id')
                            ->label('Division')
                            ->options(fn (): array => Division::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                            ->visible(fn (Get $get): bool => (bool) $get('use_division_overrides'))
                            ->live()
                            ->afterStateUpdated(fn () => $this->fillFormFromSettings())
                            ->required(fn (Get $get): bool => (bool) $get('use_division_overrides')),
                    ])
                    ->columns(2),
                Forms\Components\Tabs::make('Settings')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('General')
                            ->schema([
                                Forms\Components\TextInput::make('company_name')
                                    ->label('Company name')
                                    ->maxLength(255),
                                Forms\Components\Textarea::make('address')
                                    ->rows(3)
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('registration_lines')
                                    ->label('Registration lines')
                                    ->rows(4)
                                    ->helperText('One line per registration detail.')
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('quote_reply_minutes')
                                    ->label('Quote reply time (minutes)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxLength(10)
                                    ->helperText('Shown under the quote form: “We usually reply within X minutes.”'),
                                Forms\Components\TextInput::make('pay_to_name')
                                    ->label('Pay to name')
                                    ->maxLength(255)
                                    ->helperText('Shown on the payment form.'),
                                Forms\Components\TextInput::make('wetransfer_url')
                                    ->label('WeTransfer URL')
                                    ->url()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('ftp_software_url')
                                    ->label('FTP software download URL')
                                    ->url()
                                    ->maxLength(255),
                                Forms\Components\Textarea::make('upload_information')
                                    ->label('File upload information')
                                    ->rows(5)
                                    ->columnSpanFull()
                                    ->helperText('Shown on the Upload Files page.'),
                            ]),
                        Forms\Components\Tabs\Tab::make('Contact')
                            ->schema([
                                Forms\Components\TextInput::make('contact_phone_usa')
                                    ->label('USA phone (top strip)')
                                    ->tel()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('contact_phone_uae')
                                    ->label('UAE phone (top strip)')
                                    ->tel()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('contact_email')
                                    ->label('Email (top strip)')
                                    ->email()
                                    ->maxLength(255),
                                Forms\Components\Repeater::make('phones')
                                    ->schema([
                                        Forms\Components\TextInput::make('label')
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('number')
                                            ->tel()
                                            ->required()
                                            ->maxLength(255),
                                    ])
                                    ->columns(2)
                                    ->default([])
                                    ->columnSpanFull(),
                                Forms\Components\Repeater::make('emails')
                                    ->schema([
                                        Forms\Components\TextInput::make('label')
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('email')
                                            ->email()
                                            ->required()
                                            ->maxLength(255),
                                    ])
                                    ->columns(2)
                                    ->default([])
                                    ->columnSpanFull(),
                            ]),
                        Forms\Components\Tabs\Tab::make('Social')
                            ->schema([
                                Forms\Components\Repeater::make('social')
                                    ->label('Social links')
                                    ->schema([
                                        Forms\Components\TextInput::make('platform')
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('url')
                                            ->url()
                                            ->required()
                                            ->maxLength(255),
                                    ])
                                    ->columns(2)
                                    ->default([])
                                    ->columnSpanFull(),
                            ]),
                        Forms\Components\Tabs\Tab::make('Header & Footer')
                            ->schema([
                                Forms\Components\Textarea::make('header_text')
                                    ->label('Header text')
                                    ->rows(3)
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('footer_text')
                                    ->label('Footer text')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ]),
                        Forms\Components\Tabs\Tab::make('Scripts')
                            ->schema([
                                Forms\Components\Textarea::make('scripts_head')
                                    ->label('Head scripts')
                                    ->rows(6)
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('scripts_body')
                                    ->label('Body scripts')
                                    ->rows(6)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(SettingsService $settings): void
    {
        $state = $this->form->getState();

        $division = null;

        if (! empty($state['use_division_overrides']) && ! empty($state['division_id'])) {
            $division = Division::query()->find($state['division_id']);
        }

        $keys = [
            'company_name',
            'address',
            'registration_lines',
            'phones',
            'emails',
            'social',
            'header_text',
            'footer_text',
            'scripts_head',
            'scripts_body',
            'quote_reply_minutes',
            'pay_to_name',
            'wetransfer_url',
            'ftp_software_url',
            'upload_information',
        ];

        foreach ($keys as $key) {
            $settings->set($key, $state[$key] ?? null, $division);
        }

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }

    protected function fillFormFromSettings(): void
    {
        /** @var SettingsService $settings */
        $settings = app(SettingsService::class);

        $useOverrides = (bool) data_get($this->data, 'use_division_overrides', false);
        $divisionId = data_get($this->data, 'division_id');
        $division = ($useOverrides && $divisionId)
            ? Division::query()->find($divisionId)
            : null;

        $this->form->fill([
            'use_division_overrides' => $useOverrides,
            'division_id' => $divisionId,
            'company_name' => $settings->get('company_name', '', $division),
            'address' => $settings->get('address', '', $division),
            'registration_lines' => $settings->get('registration_lines', '', $division),
            'phones' => $settings->get('phones', [], $division) ?: [],
            'emails' => $settings->get('emails', [], $division) ?: [],
            'social' => $settings->get('social', [], $division) ?: [],
            'header_text' => $settings->get('header_text', '', $division),
            'footer_text' => $settings->get('footer_text', '', $division),
            'scripts_head' => $settings->get('scripts_head', '', $division),
            'scripts_body' => $settings->get('scripts_body', '', $division),
            'quote_reply_minutes' => $settings->get('quote_reply_minutes', '30', $division),
            'pay_to_name' => $settings->get('pay_to_name', 'Color Experts International, Inc', $division),
            'wetransfer_url' => $settings->get('wetransfer_url', 'https://wetransfer.com/', $division),
            'ftp_software_url' => $settings->get('ftp_software_url', 'https://filezilla-project.org/download.php?type=client', $division),
            'upload_information' => $settings->get('upload_information', '', $division),
        ]);
    }
}
