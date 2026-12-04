<?php

namespace Aureus\SaasManager\Filament\Tenant\Pages;

use Aureus\SaasManager\Services\GeoDataService;
use Aureus\SaasManager\Services\SettingsVisibilityService;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Webkul\Security\Settings\CurrencySettings;
use Webkul\Support\Enums\NavigationGroup;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Country;
use Webkul\Support\Models\Currency;
use Webkul\Support\Services\CompanyContext;

class MyCompanyPage extends Page implements HasForms
{
    use InteractsWithForms;

    public static function getNavigationIcon(): string|\BackedEnum|null
    {
        return SettingsVisibilityService::isRetailEnabled('retail:company:hide-icon')
            ? null
            : 'heroicon-o-building-office';
    }

    protected static ?string $navigationLabel = 'Mi Empresa';

    protected static ?string $title = 'Mi Empresa';

    protected static ?string $slug = 'my-company';

    protected static ?int $navigationSort = 0;

    protected string $view = 'saas-manager::my-company';

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Setting;
    }

    public ?array $data = [];

    public function mount(): void
    {
        GeoDataService::syncIfNeeded('pgsql');

        $company = $this->resolveCompany();
        if ($company) {
            $company->loadMissing('partner');
            $data = $company->attributesToArray();
            if ($company->partner) {
                $data['partner'] = ['avatar' => $company->partner->avatar];
            }
            $this->form->fill($data);
        }
    }

    public function form(Schema $schema): Schema
    {
        $company = $this->resolveCompany()?->loadMissing('partner');

        if (! SettingsVisibilityService::isRetailEnabled('retail:company:compact')) {
            $configured = \Webkul\Support\Filament\Resources\CompanyResource\Schemas\CompanyForm::configure($schema)
                ->statePath('data');

            return $company ? $configured->model($company) : $configured;
        }

        $useRetailLabels = SettingsVisibilityService::isRetailEnabled('retail:company:labels');

        $configured = $schema
            ->components([
                Group::make()
                    ->schema([
                        Section::make('Datos de la empresa')
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('support::filament/resources/company.form.sections.company-information.fields.name'))
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(table: 'companies', ignoreRecord: true)
                                    ->validationMessages([
                                        'unique' => 'Company name already exists. Please use a unique name.',
                                    ])
                                    ->live(onBlur: true)
                                    ->columnSpan(['default' => 1, 'sm' => 2, 'md' => 4]),
                                TextInput::make('company_id')
                                    ->label(__('support::filament/resources/company.form.sections.company-information.fields.company-id'))
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255)
                                    ->hintIcon('heroicon-o-question-mark-circle', tooltip: 'The Company ID is a unique identifier for your company.')
                                    ->columnSpan(['default' => 1, 'sm' => 1, 'md' => 2]),
                                TextInput::make('tax_id')
                                    ->label(__('support::filament/resources/company.form.sections.company-information.fields.tax-id'))
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255)
                                    ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('support::filament/resources/company.form.sections.company-information.fields.tax-id-tooltip'))
                                    ->columnSpan(['default' => 1, 'sm' => 1, 'md' => 2]),
                                TextInput::make('registration_number')
                                    ->label(__('support::filament/resources/company.form.sections.company-information.fields.registration-number'))
                                    ->maxLength(255)
                                    ->columnSpan(['default' => 1, 'sm' => 1, 'md' => 2]),
                                Select::make('currency_id')
                                    ->relationship(name: 'currency', titleAttribute: 'name')
                                    ->label('Moneda')
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->preload()
                                    ->default(fn () => settings(CurrencySettings::class)->default_currency_id ?? Currency::active()->first()?->id)
                                    ->createOptionForm([
                                        Section::make()
                                            ->schema([
                                                TextInput::make('name')
                                                    ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-name'))
                                                    ->required()
                                                    ->maxLength(255)
                                                    ->unique('currencies', 'name', ignoreRecord: true),
                                                TextInput::make('full_name')
                                                    ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-full-name'))
                                                    ->required()
                                                    ->maxLength(255)
                                                    ->unique('currencies', 'full_name', ignoreRecord: true),
                                                TextInput::make('symbol')
                                                    ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-symbol'))
                                                    ->maxLength(255)
                                                    ->required(),
                                                TextInput::make('iso_numeric')
                                                    ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-iso-numeric'))
                                                    ->numeric()
                                                    ->required(),
                                                TextInput::make('decimal_places')
                                                    ->numeric()
                                                    ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-decimal-places'))
                                                    ->required()
                                                    ->rules('min:0', 'max:10'),
                                                TextInput::make('rounding')
                                                    ->numeric()
                                                    ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-rounding'))
                                                    ->required(),
                                                Toggle::make('active')
                                                    ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-status'))
                                                    ->default(true),
                                            ])->columns(2),
                                    ])
                                    ->createOptionAction(
                                        fn (Action $action) => $action
                                            ->modalHeading(__('support::filament/resources/company.form.sections.additional-information.fields.currency-create'))
                                            ->modalSubmitActionLabel(__('support::filament/resources/company.form.sections.additional-information.fields.currency-create'))
                                            ->modalWidth('xl')
                                    )
                                    ->columnSpan(['default' => 1, 'sm' => 1, 'md' => 2]),
                                TextInput::make('website')
                                    ->url()
                                    ->prefixIcon('heroicon-o-globe-alt')
                                    ->maxLength(255)
                                    ->label(__('support::filament/resources/company.form.sections.company-information.fields.website'))
                                    ->unique(ignoreRecord: true)
                                    ->columnSpan(['default' => 1, 'sm' => 1, 'md' => 4]),
                                DatePicker::make('founded_date')
                                    ->native(false)
                                    ->label('Fecha de fundación')
                                    ->columnSpan(['default' => 1, 'sm' => 1, 'md' => 2]),
                                TextInput::make('street1')
                                    ->label('Dirección')
                                    ->maxLength(255)
                                    ->columnSpan(['default' => 1, 'sm' => 2, 'md' => 4]),
                                TextInput::make('zip')
                                    ->live()
                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.zipcode'))
                                    ->maxLength(255)
                                    ->columnSpan(['default' => 1, 'sm' => 1, 'md' => 2]),
                                Select::make('country_id')
                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.country'))
                                    ->relationship(name: 'country', titleAttribute: 'name')
                                    ->afterStateUpdated(function (Set $set, $state) {
                                        $set('state_id', null);

                                        $currencyId = Country::find($state)?->currency_id;

                                        if ($currencyId) {
                                            $set('currency_id', $currencyId);
                                        }
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->columnSpan(['default' => 1, 'sm' => 1, 'md' => 2]),
                                Select::make('state_id')
                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.state'))
                                    ->relationship(
                                        name: 'state',
                                        titleAttribute: 'name',
                                        modifyQueryUsing: fn (Get $get, Builder $query) => $query->where('country_id', $get('country_id')),
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm(function (Schema $schema, Get $get, Set $set) {
                                        return $schema
                                            ->components([
                                                TextInput::make('name')
                                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.state-name'))
                                                    ->required(),
                                                TextInput::make('code')
                                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.state-code'))
                                                    ->required()
                                                    ->unique('states'),
                                                Select::make('country_id')
                                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.country'))
                                                    ->relationship('country', 'name')
                                                    ->searchable()
                                                    ->preload()
                                                    ->live()
                                                    ->default($get('country_id'))
                                                    ->afterStateUpdated(function (Get $get) use ($set) {
                                                        $set('country_id', $get('country_id'));
                                                    }),
                                            ]);
                                    })
                                    ->columnSpan(['default' => 1, 'sm' => 1, 'md' => 2]),
                                TextInput::make('city')
                                    ->label('Ciudad')
                                    ->maxLength(255)
                                    ->columnSpan(['default' => 1, 'sm' => 1, 'md' => 2]),
                            ])
                            ->columns(['default' => 1, 'sm' => 2, 'md' => 6])
                            ->columnSpan(['default' => 1, 'lg' => 8]),
                        Section::make('Marca y contacto')
                            ->schema([
                                Group::make()
                                    ->relationship('partner', 'avatar')
                                    ->schema([
                                        FileUpload::make('avatar')
                                            ->label('Logotipo')
                                            ->image()
                                            ->imagePreviewHeight('220')
                                            ->acceptedFileTypes([
                                                'image/jpeg',
                                                'image/png',
                                                'image/gif',
                                                'image/bmp',
                                                'image/webp',
                                            ])
                                            ->directory('company-logos')
                                            ->visibility('public'),
                                    ])
                                    ->columnSpan(['default' => 1, 'sm' => 2]),
                                ColorPicker::make('color')
                                    ->label(__('support::filament/resources/company.form.sections.branding.fields.color'))
                                    ->hexColor()
                                    ->columnSpan(['default' => 1, 'sm' => 2]),
                                TextInput::make('phone')
                                    ->label('Teléfono')
                                    ->maxLength(255)
                                    ->tel()
                                    ->columnSpan(1),
                                TextInput::make('mobile')
                                    ->label('Móvil')
                                    ->maxLength(255)
                                    ->tel()
                                    ->columnSpan(1),
                                TextInput::make('email')
                                    ->label(__('support::filament/resources/company.form.sections.contact-information.fields.email'))
                                    ->maxLength(255)
                                    ->email()
                                    ->columnSpan(['default' => 1, 'sm' => 2]),
                            ])
                            ->columns(['default' => 1, 'sm' => 2])
                            ->columnSpan(['default' => 1, 'lg' => 4]),
                    ])
                    ->columns(['default' => 1, 'lg' => 12]),
            ])
            ->columns(1)
            ->statePath('data');

        return $company ? $configured->model($company) : $configured;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Guardar')
                ->icon('heroicon-o-check')
                ->color('primary')
                ->action('save'),
        ];
    }

    public function save(): void
    {
        $company = $this->resolveCompany();
        if (! $company) {
            return;
        }

        $data = $this->form->getState();
        $company->update(Arr::except($data, ['partner']));
        $company->loadMissing('partner');

        if ($company->partner && array_key_exists('partner', $data)) {
            $company->partner->update([
                'avatar' => $data['partner']['avatar'] ?? null,
            ]);
        }

        Notification::make()
            ->title('Empresa actualizada')
            ->body('Los datos de tu empresa se guardaron correctamente.')
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }

    protected function resolveCompany(): ?Company
    {
        if (class_exists(CompanyContext::class)) {
            $current = app(CompanyContext::class)->currentCompany();
            if ($current) {
                return $current;
            }
        }

        return Company::query()->orderBy('id')->first();
    }
}
