<?php

namespace Aureus\SaasManager\Filament\Pages;

use Aureus\SaasManager\SaasManagerServiceProvider;
use Aureus\SaasManager\Services\BrandingService;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SuperAdminBrandingPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static ?string $navigationLabel = 'Marca y Colores';

    protected static ?string $title = 'Personalización de Marca';

    protected static ?string $slug = 'branding';

    protected static ?int $navigationSort = 5;

    protected string $view = 'saas-manager::super-admin-branding';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(BrandingService::getBranding());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('branding')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Colores de marca')
                            ->icon('heroicon-o-swatch')
                            ->schema([
                                Section::make('Colores de marca')
                                    ->description('Define los colores del panel Super Admin y aplícalos a tus empresas.')
                                    ->columns(3)
                                    ->schema([
                                        ColorPicker::make('primary_color')->label('Primario')->hexColor()->live(onBlur: true),
                                        ColorPicker::make('gray_color')->label('Gris')->hexColor()->live(onBlur: true),
                                        ColorPicker::make('danger_color')->label('Peligro')->hexColor()->live(onBlur: true),
                                        ColorPicker::make('info_color')->label('Información')->hexColor()->live(onBlur: true),
                                        ColorPicker::make('success_color')->label('Éxito')->hexColor()->live(onBlur: true),
                                        ColorPicker::make('warning_color')->label('Advertencia')->hexColor()->live(onBlur: true),
                                    ]),

                                Section::make('Paletas de colores sugeridas')
                                    ->description('Elige entre las paletas prediseñadas o personaliza la tuya.')
                                    ->schema([
                                        View::make('support::filament.clusters.settings.pages.branding-palettes')
                                            ->viewData(fn (): array => [
                                                'palettes' => $this->getPalettes(),
                                                'selected' => $this->detectSelectedPalette(),
                                            ])
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Logotipo y favicon')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Section::make('Logotipo y favicon')
                                    ->description('Sube los logotipos y el favicon del panel Super Admin.')
                                    ->columns(2)
                                    ->schema([
                                        FileUpload::make('light_logo')
                                            ->label('Logotipo (modo claro)')
                                            ->image()
                                            ->acceptedFileTypes(['image/*'])
                                            ->disk('public')
                                            ->directory('branding')
                                            ->visibility('public'),

                                        FileUpload::make('dark_logo')
                                            ->label('Logotipo (modo oscuro)')
                                            ->image()
                                            ->acceptedFileTypes(['image/*'])
                                            ->disk('public')
                                            ->directory('branding')
                                            ->visibility('public'),

                                        FileUpload::make('favicon')
                                            ->label('Favicon')
                                            ->image()
                                            ->acceptedFileTypes(['image/*'])
                                            ->disk('public')
                                            ->directory('branding')
                                            ->visibility('public'),

                                        TextInput::make('logo_height')
                                            ->label('Altura del logotipo')
                                            ->placeholder('2rem')
                                            ->helperText('Ej. 2rem, 2.5rem o 36px'),
                                    ]),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function applyPalette(string $key): void
    {
        $palettes = $this->getPalettes();
        if (! isset($palettes[$key])) {
            return;
        }

        foreach ($palettes[$key]['colors'] as $field => $hex) {
            $this->data[$field] = $hex;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('applyToTenants')
                ->label('Aplicar a todas las empresas')
                ->icon('heroicon-o-building-office-2')
                ->color('gray')
                ->outlined()
                ->requiresConfirmation()
                ->modalHeading('Aplicar colores a todas las empresas activas')
                ->modalDescription('Se guardarán estos colores en Super Admin y en cada empresa activa.')
                ->action(function (): void {
                    $state = $this->form->getState();
                    BrandingService::saveBranding($state);
                    $count = BrandingService::applyToAllTenants($state);

                    Notification::make()
                        ->title('Marca aplicada')
                        ->body("Actualizado en Super Admin y {$count} empresas activas.")
                        ->success()
                        ->send();

                    $this->redirect(static::getUrl());
                }),

            Action::make('save')
                ->label('Guardar cambios')
                ->icon('heroicon-o-check')
                ->color('primary')
                ->action('save'),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();
        BrandingService::saveBranding($state);

        Notification::make()
            ->title('Marca actualizada')
            ->body('Los colores y logotipos de Super Admin se guardaron correctamente.')
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }

    protected function getPalettes(): array
    {
        $core = [
            'coral' => [
                'name' => 'Coral',
                'colors' => [
                    'primary_color' => '#e74643',
                    'gray_color' => '#52525c',
                    'danger_color' => '#dc2626',
                    'info_color' => '#155dfc',
                    'success_color' => '#00a63e',
                    'warning_color' => '#e17100',
                ],
            ],
            'ocean' => [
                'name' => 'Océano',
                'colors' => [
                    'primary_color' => '#155dfc',
                    'gray_color' => '#475569',
                    'danger_color' => '#dc2626',
                    'info_color' => '#0ea5e9',
                    'success_color' => '#059669',
                    'warning_color' => '#d97706',
                ],
            ],
            'forest' => [
                'name' => 'Bosque',
                'colors' => [
                    'primary_color' => '#047857',
                    'gray_color' => '#44403c',
                    'danger_color' => '#dc2626',
                    'info_color' => '#0284c7',
                    'success_color' => '#16a34a',
                    'warning_color' => '#ca8a04',
                ],
            ],
            'purple' => [
                'name' => 'Púrpura',
                'colors' => [
                    'primary_color' => '#7c3aed',
                    'gray_color' => '#52525b',
                    'danger_color' => '#e11d48',
                    'info_color' => '#6366f1',
                    'success_color' => '#10b981',
                    'warning_color' => '#f59e0b',
                ],
            ],
            'modern' => [
                'name' => 'Moderno',
                'colors' => [
                    'primary_color' => '#52525c',
                    'gray_color' => '#71717a',
                    'danger_color' => '#dc2626',
                    'info_color' => '#2563eb',
                    'success_color' => '#16a34a',
                    'warning_color' => '#d97706',
                ],
            ],
        ];

        return array_merge($core, SaasManagerServiceProvider::getExtraBrandingPalettes());
    }

    protected function detectSelectedPalette(): ?string
    {
        $defaults = BrandingService::defaultColors();
        $current = [];
        foreach (array_keys($defaults) as $field) {
            $current[$field] = Str::lower((string) ($this->data[$field] ?? $defaults[$field]));
        }

        foreach ($this->getPalettes() as $key => $palette) {
            $cmp = array_map(fn (string $h): string => Str::lower($h), $palette['colors']);
            if ($cmp === $current) {
                return $key;
            }
        }

        return null;
    }
}
