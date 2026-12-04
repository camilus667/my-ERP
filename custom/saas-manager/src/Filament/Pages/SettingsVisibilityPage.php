<?php

namespace Aureus\SaasManager\Filament\Pages;

use Aureus\SaasManager\Models\Tenant;
use Aureus\SaasManager\Services\SettingsVisibilityService;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SettingsVisibilityPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationLabel = 'Ajustes Globales';

    protected static ?string $title = 'Visibilidad de Ajustes y Plantillas';

    protected static ?string $slug = 'settings-visibility';

    protected static ?int $navigationSort = 4;

    protected string $view = 'saas-manager::settings-visibility';

    public ?string $scope = 'global';

    public ?string $selectedPreset = 'full';

    public ?array $data = [];

    public function mount(): void
    {
        $tenantId = request()->integer('tenant_id');
        if ($tenantId) {
            $tenant = Tenant::find($tenantId);
            if ($tenant && $tenant->slug !== 'empresa-base') {
                $this->scope = (string) $tenantId;
            }
        }

        $this->loadScopeState();
    }

    public function updatedScope(): void
    {
        $this->loadScopeState();
    }

    protected function resolveScopeTenantId(): ?int
    {
        return ($this->scope && $this->scope !== 'global') ? (int) $this->scope : null;
    }

    protected function loadScopeState(): void
    {
        $tenantId = $this->resolveScopeTenantId();
        $profile = SettingsVisibilityService::getProfile($tenantId);

        $this->selectedPreset = $profile['preset_key'] ?: 'custom';
        $disabled = $profile['disabled_slugs'];

        $state = [
            'scope_select' => $this->scope ?? 'global',
            'preset_select' => $this->selectedPreset,
        ];

        foreach ($this->groupedCatalog() as $group => $items) {
            $key = $this->groupKey($group);
            $state[$key] = array_values(array_diff(array_keys($items), $disabled));
        }

        $this->form->fill($state);
    }

    public function applyPreset(string $presetKey): void
    {
        if (! array_key_exists($presetKey, SettingsVisibilityService::getPresets())) {
            return;
        }

        $tenantId = $this->resolveScopeTenantId();
        $disabled = SettingsVisibilityService::getPresetDisabledSlugs($presetKey);
        SettingsVisibilityService::saveProfile($tenantId, $disabled, $presetKey);
        $this->loadScopeState();

        $presetLabel = SettingsVisibilityService::getPresets()[$presetKey]['label'];
        $scopeLabel = $tenantId ? ('empresa #' . $tenantId) : 'Empresa Base';

        Notification::make()
            ->title("Plantilla «{$presetLabel}» aplicada")
            ->body("Guardado para {$scopeLabel}.")
            ->success()
            ->send();
    }

    public function form(Schema $schema): Schema
    {
        $tenantOptions = ['global' => 'Empresa Base (Base Global para todas)'];
        foreach (Tenant::where('slug', '!=', 'empresa-base')->orderBy('name')->pluck('name', 'id') as $id => $name) {
            $hasOverride = SettingsVisibilityService::hasCustomOverride((int) $id);
            $tenantOptions[(string) $id] = $name . ($hasOverride ? ' ★ (Personalizado)' : '');
        }

        $presetOptions = [];
        foreach (SettingsVisibilityService::getPresets() as $key => $meta) {
            $presetOptions[$key] = $meta['label'];
        }
        $presetOptions['custom'] = 'Personalizado';

        $buildCards = function (array $groups): array {
            $cards = [];
            foreach ($groups as $group => $items) {
                $key = $this->groupKey($group);
                $options = [];
                foreach ($items as $slug => $meta) {
                    $options[$slug] = $meta['label'];
                }

                $cards[] = Section::make($group)
                    ->compact()
                    ->columnSpan(1)
                    ->schema([
                        CheckboxList::make($key)
                            ->hiddenLabel()
                            ->options($options)
                            ->columns(1),
                    ]);
            }

            return $cards;
        };

        $byModule = $this->groupedCatalogByModule();

        return $schema
            ->components([
                Section::make()
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('scope_select')
                                    ->label('Empresa a configurar')
                                    ->options($tenantOptions)
                                    ->live()
                                    ->afterStateUpdated(function (?string $state): void {
                                        $this->scope = $state ?: 'global';
                                        $this->loadScopeState();
                                    }),

                                Select::make('preset_select')
                                    ->label('Plantilla rápida')
                                    ->options($presetOptions)
                                    ->live()
                                    ->afterStateUpdated(function (?string $state): void {
                                        if ($state && $state !== 'custom') {
                                            $this->applyPreset($state);
                                        }
                                    }),
                            ]),
                    ]),

                Tabs::make('Módulos')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Panel de control')
                            ->icon('heroicon-o-squares-2x2')
                            ->schema($buildCards($byModule['dashboard'] ?? [])),

                        Tab::make('Contacto')
                            ->icon('heroicon-o-users')
                            ->schema($buildCards($byModule['contacts'] ?? [])),

                        Tab::make('Inventario')
                            ->icon('heroicon-o-archive-box')
                            ->schema($buildCards($byModule['inventory'] ?? [])),

                        Tab::make('Configuración (Mi Empresa)')
                            ->icon('heroicon-o-building-office')
                            ->schema($buildCards($byModule['company'] ?? [])),

                        Tab::make('Ajustes Generales')
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([
                                Grid::make(['default' => 1, 'md' => 2, 'lg' => 3, 'xl' => 4])
                                    ->extraAttributes(['class' => 'saas-settings-compact-grid'])
                                    ->schema($buildCards($byModule['general'] ?? [])),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        $tenantId = $this->resolveScopeTenantId();

        $actions = [
            Action::make('presetRetailBasic')
                ->label('Retail Básico')
                ->icon('heroicon-o-shopping-bag')
                ->color('warning')
                ->outlined()
                ->size('sm')
                ->action(fn () => $this->applyPreset('retail_basic')),

            Action::make('presetRetailStandard')
                ->label('Retail Estándar')
                ->icon('heroicon-o-building-storefront')
                ->color('info')
                ->outlined()
                ->size('sm')
                ->action(fn () => $this->applyPreset('retail_standard')),

            Action::make('presetFull')
                ->label('Completo')
                ->icon('heroicon-o-check-circle')
                ->color('gray')
                ->outlined()
                ->size('sm')
                ->action(fn () => $this->applyPreset('full')),
        ];

        if ($tenantId === null) {
            $actions[] = Action::make('applyBaseToAll')
                ->label('Aplicar a todas')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->outlined()
                ->size('sm')
                ->requiresConfirmation()
                ->modalHeading('Aplicar Empresa Base a todas las empresas')
                ->modalDescription('Esto eliminará las personalizaciones individuales de las demás empresas para que todas usen exactamente la configuración de Empresa Base.')
                ->action(function (): void {
                    foreach (Tenant::where('slug', '!=', 'empresa-base')->pluck('id') as $id) {
                        SettingsVisibilityService::resetTenantOverride((int) $id);
                    }
                    $this->loadScopeState();

                    Notification::make()
                        ->title('Empresa Base aplicada a todas')
                        ->body('Todas las empresas ahora heredan la configuración de Empresa Base.')
                        ->success()
                        ->send();
                });
        } elseif (SettingsVisibilityService::hasCustomOverride($tenantId)) {
            $actions[] = Action::make('resetToGlobal')
                ->label('Aplicar Empresa Base')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->outlined()
                ->size('sm')
                ->action(function () use ($tenantId): void {
                    SettingsVisibilityService::resetTenantOverride($tenantId);
                    $this->loadScopeState();

                    Notification::make()
                        ->title('Empresa Base aplicada')
                        ->body('Esta empresa ahora hereda la configuración de Empresa Base.')
                        ->success()
                        ->send();
                });
        }

        $actions[] = Action::make('save')
            ->label('Guardar cambios')
            ->icon('heroicon-o-check')
            ->color('primary')
            ->size('sm')
            ->action('save');

        return $actions;
    }

    public function save(): void
    {
        $formData = $this->form->getState();
        $enabled = [];

        foreach ($this->groupedCatalog() as $group => $items) {
            $key = $this->groupKey($group);
            $enabled = array_merge($enabled, (array) ($formData[$key] ?? []));
        }

        $allSlugs = array_keys(SettingsVisibilityService::getCatalog());
        $disabled = array_values(array_diff($allSlugs, $enabled));
        $tenantId = $this->resolveScopeTenantId();

        SettingsVisibilityService::saveProfile($tenantId, $disabled, 'custom');
        $this->loadScopeState();

        $scopeText = $tenantId ? 'la empresa seleccionada' : 'Empresa Base (aplica a todas)';

        Notification::make()
            ->title('Configuración guardada')
            ->body(count($disabled) . " opciones ocultas para {$scopeText}.")
            ->success()
            ->send();
    }

    protected function groupedCatalog(): array
    {
        $grouped = [];
        foreach (SettingsVisibilityService::getCatalog() as $slug => $meta) {
            $grouped[$meta['group']][$slug] = $meta;
        }

        return $grouped;
    }

    protected function groupedCatalogByModule(): array
    {
        $byModule = [];
        foreach (SettingsVisibilityService::getCatalog() as $slug => $meta) {
            $module = $meta['module'] ?? 'general';
            $byModule[$module][$meta['group']][$slug] = $meta;
        }

        return $byModule;
    }

    protected function groupKey(string $group): string
    {
        return 'group_' . Str::slug($group, '_');
    }
}
