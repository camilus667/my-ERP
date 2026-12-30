<?php

namespace Aureus\SaasManager;

use Aureus\SaasManager\Console\Commands\CreateSuperAdminCommand;
use Aureus\SaasManager\Console\Commands\MigrateTenantsCommand;
use Aureus\SaasManager\Filament\Tenant\Pages\MyCompanyPage;
use Aureus\SaasManager\Http\Controllers\CentralLoginController;
use Aureus\SaasManager\Http\Controllers\ImpersonationController;
use Aureus\SaasManager\Http\Middleware\IdentifyTenant;
use Aureus\SaasManager\Models\SuperAdmin;
use Aureus\SaasManager\Services\TableColumnManagerService;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Panel;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\View\TablesRenderHook;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class SaasManagerServiceProvider extends ServiceProvider
{
    protected function registerCustomModuleAutoloaders(): void
    {
        $map = [
            'Aureus\\InventoriesCustom\\' => __DIR__ . '/../../inventories-custom/src/',
            'Aureus\\ContactsCustom\\'    => __DIR__ . '/../../contacts-custom/src/',
        ];

        spl_autoload_register(static function (string $class) use ($map): void {
            foreach ($map as $prefix => $baseDir) {
                if (str_starts_with($class, $prefix)) {
                    $relative = str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                    $file = $baseDir . $relative;
                    if (is_file($file)) {
                        require_once $file;
                    }

                    return;
                }
            }
        });
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/saas.php', 'saas');

        $this->registerCustomModuleAutoloaders();

        if (class_exists(\Aureus\InventoriesCustom\InventoriesCustomServiceProvider::class)) {
            $this->app->register(\Aureus\InventoriesCustom\InventoriesCustomServiceProvider::class);
        }

        if (class_exists(\Aureus\ContactsCustom\ContactsCustomServiceProvider::class)) {
            $this->app->register(\Aureus\ContactsCustom\ContactsCustomServiceProvider::class);
        }

        if (class_exists(\Aureus\PosModern\PosModernServiceProvider::class)) {
            $this->app->register(\Aureus\PosModern\PosModernServiceProvider::class);
        }

        if (class_exists(\Webkul\Support\Filament\Resources\CurrencyResource\Pages\EditCurrency::class)) {
            $this->app->bind(
                \Webkul\Support\Filament\Resources\CurrencyResource\Pages\EditCurrency::class,
                \Aureus\SaasManager\Filament\Overrides\EditCurrencyClean::class,
            );
        }

        if (class_exists(\Webkul\Security\Filament\Resources\UserResource\Pages\CreateUser::class)) {
            $this->app->bind(
                \Webkul\Security\Filament\Resources\UserResource\Pages\CreateUser::class,
                \Aureus\SaasManager\Filament\Overrides\CreateUserClean::class,
            );
        }

        if (class_exists(\Webkul\Security\Filament\Resources\UserResource\Pages\EditUser::class)) {
            $this->app->bind(
                \Webkul\Security\Filament\Resources\UserResource\Pages\EditUser::class,
                \Aureus\SaasManager\Filament\Overrides\EditUserClean::class,
            );
        }

        // Registrar página "Mi Empresa" en la barra de Configuración del panel admin
        Panel::configureUsing(function (Panel $panel): void {
            if ($panel->getId() === 'admin') {
                $panel->pages([
                    MyCompanyPage::class,
                ]);
            }
        });

        if (! $this->app->runningInConsole() && isset($_SERVER['HTTP_HOST'])) {
            $isHttps = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
                || str_contains($_SERVER['HTTP_CF_VISITOR'] ?? '', 'https');
            $origin = ($isHttps ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
            Config::set('app.url', $origin);
            Config::set('app.asset_url', $origin);
            Config::set('filesystems.disks.public.url', "{$origin}/saas/storage");
            if ($isHttps) {
                URL::forceScheme('https');
            }
        }
    }

    public function boot(): void
    {
        EncryptCookies::except(IdentifyTenant::COOKIE_NAME);

        $this->configureCentralConnection();
        $this->configureSuperAdminAuth();

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'saas-manager');

        $this->app->booted(function (): void {
            $translator = $this->app->make('translator');
            $translator->load('*', 'validation', 'es');
            $translator->addLines([
                'validation.min.array' => 'El campo :attribute debe tener al menos :min elementos.',
                'validation.in'        => 'El valor seleccionado para :attribute no es válido.',
            ], 'es');
            $translator->load('filament-tables', 'table', 'es');
            $translator->addLines([
                'table.column_manager.actions.reset.label' => 'Resetear',
                'table.column_manager.actions.apply.label' => 'Aplicar',
            ], 'es', 'filament-tables');
        });

        // Inyectar estilos personalizados en el panel sin modificar el core
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn () => view('saas-manager::custom-styles'),
        );

        // Permitir ocultar/mostrar cualquier columna y reordenar columnas en todas las tablas
        Column::configureUsing(function (Column $column): void {
            $column->toggleable();

            if ($column->getName() === 'job_title') {
                $column->hidden(fn ($livewire): bool => $livewire instanceof \Webkul\Partner\Filament\Resources\PartnerResource\Pages\ListPartners);
            }
        });

        // Ocultar campos B2B innecesarios en el formulario de Contactos para empresas retail
        Field::configureUsing(function (Field $field): void {
            if (! in_array($field->getName(), ['job_title', 'title_id', 'website', 'street2', 'industry_id'], true)) {
                return;
            }

            $field->hidden(function ($livewire): bool {
                return $livewire instanceof \Webkul\Partner\Filament\Resources\PartnerResource\Pages\CreatePartner
                    || $livewire instanceof \Webkul\Partner\Filament\Resources\PartnerResource\Pages\EditPartner
                    || $livewire instanceof \Webkul\Partner\Filament\Resources\PartnerResource\Pages\ManageContacts;
            });
        });

        Table::configureUsing(function (Table $table): void {
            $table
                ->reorderableColumns()
                ->persistColumnsInSession()
                ->columnManagerMaxHeight('34rem')
                ->columnManagerColumns(2)
                ->columnManagerWidth(Width::Medium);
        });

        // Mejorar selector de Moneda Base en Gestionar moneda (todas las monedas con nombre/país, símbolo y sin duplicados)
        Livewire::listen('call', function ($component, $method, $params = []) {
            if (
                class_exists(\Webkul\Support\Filament\Clusters\Settings\Pages\ManageBranding::class)
                && $component instanceof \Webkul\Support\Filament\Clusters\Settings\Pages\ManageBranding
                && $method === 'applyPalette'
            ) {
                $key = $params[0] ?? null;
                $extra = self::getExtraBrandingPalettes();
                if ($key && isset($extra[$key])) {
                    foreach ($extra[$key]['colors'] as $field => $hex) {
                        $component->data[$field] = $hex;
                    }
                }

                return null;
            }

            if (
                class_exists(\Webkul\Security\Filament\Clusters\Settings\Pages\ManageCurrency::class)
                && $component instanceof \Webkul\Security\Filament\Clusters\Settings\Pages\ManageCurrency
            ) {
                $this->applyCurrencySelectOptions($component);

                if ($method === 'save') {
                    return function () use ($component): void {
                        try {
                            $currencyId = $component->data['default_currency_id'] ?? null;
                            if ($currencyId && class_exists(\Webkul\Support\Models\Currency::class)) {
                                \Webkul\Support\Models\Currency::where('id', $currencyId)
                                    ->where('active', false)
                                    ->update(['active' => true]);

                                if (class_exists(\Webkul\Support\Services\CompanyContext::class)) {
                                    $company = app(\Webkul\Support\Services\CompanyContext::class)->currentCompany();
                                    if ($company) {
                                        $company->update(['currency_id' => $currencyId]);
                                    }
                                }
                            }
                        } catch (\Throwable) {
                        }
                    };
                }
            }

            return null;
        });

        // Botón para fijar el orden actual como Default Global desde la Empresa Base
        FilamentView::registerRenderHook(
            PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE,
            fn () => view('saas-manager::default-columns-button'),
        );
        FilamentView::registerRenderHook(
            PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_BEFORE,
            fn () => view('saas-manager::default-columns-button'),
        );

        // Persistir orden y visibilidad de columnas por empresa (y fallback al Default Global de Empresa Base)
        Livewire::listen('call', function ($component, $method) {
            if (! method_exists($component, 'getTableColumnsSessionKey')) {
                return null;
            }

            if ($method === 'applyTableColumnManager') {
                return function () use ($component): void {
                    try {
                        $tenantId = TableColumnManagerService::resolveCurrentTenantId();
                        $rawKey = get_class($component);
                        $tableKey = TableColumnManagerService::resolveCanonicalTableKey($rawKey);
                        $fallbackLabel = method_exists($component, 'getTitle') ? (string) $component->getTitle() : class_basename($rawKey);
                        $tableLabel = TableColumnManagerService::resolveTableLabel($tableKey, $fallbackLabel);
                        $wasReordered = (bool) session()->get($component->getHasReorderedTableColumnsSessionKey(), false);

                        if (! empty($component->tableColumns)) {
                            TableColumnManagerService::saveForTenant(
                                $tableKey,
                                $tenantId,
                                $component->tableColumns,
                                $wasReordered,
                                $tableLabel
                            );
                        }
                    } catch (\Throwable) {
                    }
                };
            }

            if ($method === 'resetTableColumnManager') {
                return function () use ($component): void {
                    try {
                        $tenantId = TableColumnManagerService::resolveCurrentTenantId();
                        $tableKey = TableColumnManagerService::resolveCanonicalTableKey(get_class($component));
                        $globalDefault = TableColumnManagerService::resetForTenant($tableKey, $tenantId);

                        if ($globalDefault && ! empty($globalDefault->columns_state)) {
                            $merged = TableColumnManagerService::mergeWithDefault(
                                $globalDefault->columns_state,
                                $component->getDefaultTableColumnState()
                            );
                            $component->applyTableColumnManager($merged, (bool) $globalDefault->was_reordered);
                        }
                    } catch (\Throwable) {
                    }
                };
            }

            return null;
        });

        // Alinear título y breadcrumbs en la misma fila en todas las pantallas (posición fija del breadcrumb)
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            static fn (): HtmlString => new HtmlString(<<<'HTML'
<style>
@media (min-width: 640px) {
    .fi-header {
        align-items: center !important;
        gap: 1rem !important;
    }
    .fi-header > div:first-child {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 0.75rem !important;
        min-width: 0 !important;
        flex: 1 1 auto !important;
    }
    .fi-header .fi-header-heading {
        order: 1 !important;
        margin: 0 !important;
        flex: 0 0 auto !important;
        max-width: 420px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }
    .fi-header .fi-breadcrumbs {
        order: 2 !important;
        margin: 0 !important;
        padding-left: 0.75rem !important;
        border-left: 1px solid rgba(148, 163, 184, 0.28) !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        overflow: hidden !important;
    }
    .fi-header .fi-breadcrumbs-list {
        flex-wrap: nowrap !important;
        white-space: nowrap !important;
        overflow: hidden !important;
    }
    .fi-header .fi-header-actions-ctn {
        flex: 0 0 auto !important;
    }
}
/* Compactar altura de filas (~5.5px menos) en todas las tablas */
.fi-ta-table tbody td.fi-ta-cell {
    padding-top: 0 !important;
    padding-bottom: 0 !important;
    height: auto !important;
}
.fi-ta-table tbody td.fi-ta-cell .fi-ta-col,
.fi-ta-table tbody td.fi-ta-cell .fi-ta-col-wrp,
.fi-ta-table tbody td.fi-ta-cell .fi-ta-text,
.fi-ta-table tbody td.fi-ta-cell .fi-ta-icon,
.fi-ta-table tbody td.fi-ta-cell .fi-ta-image,
.fi-ta-table tbody td.fi-ta-cell .fi-ta-color,
.fi-ta-table tbody td.fi-ta-cell .fi-ta-actions {
    padding-top: 0.29rem !important;
    padding-bottom: 0.29rem !important;
    min-height: 0 !important;
}
.fi-ta-table tbody td.fi-ta-cell .fi-ta-color {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
}
.fi-ta-table tbody td.fi-ta-cell .fi-ta-color-item {
    height: 1.25rem !important;
    width: 1.25rem !important;
    border-radius: 0.3rem !important;
}
.fi-ta-table tbody td.fi-ta-cell > a,
.fi-ta-table tbody td.fi-ta-cell > div {
    padding-top: 0.16rem !important;
    padding-bottom: 0.16rem !important;
}
.fi-ta-table tbody td.fi-ta-cell .fi-ta-image img {
    height: 1.78rem !important;
    width: 1.78rem !important;
}
.fi-ta-table tbody td.fi-ta-selection-cell,
.fi-ta-table tbody td.fi-ta-actions-cell {
    padding-top: 0.22rem !important;
    padding-bottom: 0.22rem !important;
    padding-left: 6px !important;
    padding-right: 6px !important;
    width: 1% !important;
}
.fi-ta-table thead th.fi-ta-selection-cell,
.fi-ta-table thead th.fi-ta-actions-cell {
    padding-left: 6px !important;
    padding-right: 6px !important;
    width: 1% !important;
}
.fi-ta-table thead th.fi-ta-header-cell:not(.fi-ta-selection-cell),
.fi-ta-table tbody td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell) {
    padding-left: 6px !important;
    padding-right: 6px !important;
}
/* Ancho y espaciado global para columnas monetarias (costo, precio, totales) */
.fi-ta-table thead th.fi-ta-header-cell.saas-money-col,
.fi-ta-table tbody td.fi-ta-cell.saas-money-col {
    min-width: 118px !important;
    padding-left: 14px !important;
    padding-right: 14px !important;
    white-space: nowrap !important;
}
/* Margen lateral global en primera y última columna de todas las tablas (Admin y SuperAdmin) */
.fi-ta-table thead tr > th.fi-ta-header-cell:first-child,
.fi-ta-table tbody tr > td.fi-ta-cell:first-child,
.fi-ta-table thead tr > th.fi-ta-selection-cell:first-child,
.fi-ta-table tbody tr > td.fi-ta-selection-cell:first-child,
.fi-ta-table thead tr > th.fi-ta-header-cell:not(.fi-ta-selection-cell):first-child,
.fi-ta-table tbody tr > td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell):first-child {
    padding-left: 1.25rem !important;
}
.fi-ta-table thead tr > th.fi-ta-header-cell:last-child,
.fi-ta-table tbody tr > td.fi-ta-cell:last-child,
.fi-ta-table thead tr > th.fi-ta-actions-cell:last-child,
.fi-ta-table tbody tr > td.fi-ta-actions-cell:last-child,
.fi-ta-table thead tr > th.fi-ta-header-cell:not(.fi-ta-selection-cell):last-child,
.fi-ta-table tbody tr > td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell):last-child {
    padding-right: 1.25rem !important;
}
.fi-ta-table thead th.fi-ta-header-cell:first-child .fi-ta-header-cell-label,
.fi-ta-table tbody td.fi-ta-cell:first-child .fi-ta-text,
.fi-ta-table tbody td.fi-ta-cell:first-child .fi-ta-col-wrp {
    padding-left: 0 !important;
}
.fi-ta-table tbody td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell) .fi-ta-text,
.fi-ta-table tbody td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell) .fi-ta-icon,
.fi-ta-table tbody td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell) .fi-ta-image,
.fi-ta-table tbody td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell) .fi-ta-color,
.fi-ta-table tbody td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell) .fi-ta-col,
.fi-ta-table tbody td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell) .fi-ta-col-wrp {
    padding-left: 0 !important;
    padding-right: 0 !important;
}
.fi-ta-table thead th.fi-align-center .fi-ta-header-cell-sort-btn,
.fi-ta-table thead th.fi-align-center > div,
.fi-ta-table thead th.fi-align-center > span {
    justify-content: center !important;
    width: auto !important;
    margin-left: auto !important;
    margin-right: auto !important;
}
.fi-ta-table {
    width: 100% !important;
    max-width: 100% !important;
}
/* Quitar doble flecha nativa en selects de barra de tabla y paginación */
.fi-ta-header-toolbar select,
.fi-ta-pagination select,
.fi-pagination select {
    -webkit-appearance: none !important;
    -moz-appearance: none !important;
    appearance: none !important;
    background-image: none !important;
}
/* Fila de Descuentos POS con espaciado uniforme exacto (sin huecos por ToggleButtons/Toggle) */
.pos-discount-row-section .fi-section-content.fi-grid {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: flex-end !important;
    gap: 1rem !important;
}
.pos-discount-row-section .fi-section-content.fi-grid > .fi-grid-col {
    width: auto !important;
    min-width: 0 !important;
    grid-column: unset !important;
}
.pos-discount-row-section .fi-grid-col:has(.pos-disc-name) {
    flex: 2 1 200px !important;
}
.pos-discount-row-section .fi-grid-col:has(.pos-disc-amount) {
    flex: 0 0 110px !important;
}
.pos-discount-row-section .fi-grid-col:has(.pos-disc-unit) {
    flex: 0 0 auto !important;
}
.pos-discount-row-section .fi-grid-col:has(.pos-disc-scope) {
    flex: 1.4 1 180px !important;
}
.pos-discount-row-section .fi-grid-col:has(.pos-disc-toggle) {
    flex: 0 0 auto !important;
    padding-bottom: 0.25rem !important;
}
/* Ocultar barra inferior de acciones de formulario desde el primer frame (evitar parpadeo al moverlas arriba junto a Borrar) */
.fi-page-content form.fi-sc-form .fi-grid-col:has(> .fi-sc-component > .fi-sc-actions),
.fi-page-content form.fi-sc-form .fi-sc-actions {
    visibility: hidden !important;
    height: 0 !important;
    min-height: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
}
.fi-modal .fi-sc-actions {
    visibility: visible !important;
    height: auto !important;
    min-height: auto !important;
    overflow: visible !important;
}
/* Icono compacto de Carga Rápida en todo el sistema */
.fi-quick-setup-btn svg,
.fi-quick-setup-btn .fi-btn-icon,
.fi-quick-setup-btn .fi-icon-btn-icon {
    width: 0.92rem !important;
    height: 0.92rem !important;
}
.fi-icon-btn.fi-quick-setup-btn {
    width: 1.55rem !important;
    height: 1.55rem !important;
    min-width: 1.55rem !important;
    min-height: 1.55rem !important;
    padding: 0.2rem !important;
}
/* Gestor de Columnas (Column Manager): 1 columna por defecto; 2 columnas automáticamente solo si hay muchos ítems (> 12) */
.fi-dropdown-panel:has(.fi-ta-col-manager) {
    width: max-content !important;
    min-width: 240px !important;
    max-width: min(94vw, 360px) !important;
}
.fi-dropdown-panel:has(.fi-ta-col-manager)[data-saas-cols="2"] {
    min-width: 390px !important;
    max-width: min(94vw, 520px) !important;
}
.fi-ta-col-manager .fi-ta-col-manager-items,
.fi-ta-col-manager .fi-ta-col-manager-group-items,
.fi-ta-col-manager-items.fi-grid,
.fi-ta-col-manager-items.fi-grid-direction-col,
div.fi-ta-col-manager > div.fi-ta-col-manager-items {
    display: grid !important;
    grid-template-columns: minmax(180px, 1fr) !important;
    grid-auto-flow: row !important;
    --cols-default: 1 !important;
    --cols-sm: 1 !important;
    --cols-md: 1 !important;
    --cols-lg: 1 !important;
    --cols-xl: 1 !important;
    columns: unset !important;
    column-count: unset !important;
    column-gap: 1.25rem !important;
    row-gap: 0.4rem !important;
}
.fi-dropdown-panel[data-saas-cols="2"] .fi-ta-col-manager .fi-ta-col-manager-items,
.fi-dropdown-panel[data-saas-cols="2"] .fi-ta-col-manager .fi-ta-col-manager-group-items,
.fi-dropdown-panel[data-saas-cols="2"] .fi-ta-col-manager-items.fi-grid,
.fi-dropdown-panel[data-saas-cols="2"] .fi-ta-col-manager-items.fi-grid-direction-col,
.fi-dropdown-panel[data-saas-cols="2"] div.fi-ta-col-manager > div.fi-ta-col-manager-items {
    grid-template-columns: repeat(2, minmax(150px, 1fr)) !important;
    --cols-default: 2 !important;
    --cols-sm: 2 !important;
    --cols-md: 2 !important;
    --cols-lg: 2 !important;
    --cols-xl: 2 !important;
}
.fi-ta-col-manager .fi-ta-col-manager-items > div {
    display: block !important;
    width: auto !important;
    grid-column: span 1 / span 1 !important;
    margin: 0 !important;
}
.fi-ta-col-manager .fi-ta-col-manager-header {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 0.75rem !important;
}
.fi-ta-col-manager .fi-ta-col-manager-item {
    break-inside: avoid !important;
    white-space: nowrap !important;
}
.fi-ta-col-manager .fi-ta-col-manager-actions-ctn {
    display: flex !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 0.35rem !important;
}
.fi-ta-col-manager .fi-ta-col-manager-actions-ctn .fi-btn {
    white-space: nowrap !important;
    padding-left: 0.55rem !important;
    padding-right: 0.55rem !important;
    font-size: 0.78rem !important;
}
.fi-ta-table thead th.fi-ta-header-cell .fi-ta-header-cell-label,
.fi-ta-table thead th.fi-ta-header-cell-sort-btn {
    white-space: nowrap !important;
}
.fi-ta-table tbody td.fi-ta-cell .fi-ta-actions,
.fi-ta-table tbody .fi-ta-actions {
    gap: 0.25rem !important;
}
.fi-ta-table tbody td.fi-ta-cell.fi-align-center .fi-ta-text,
.fi-ta-table tbody td.fi-ta-cell.fi-align-center .fi-ta-col,
.fi-ta-table tbody td.fi-ta-cell.fi-align-center .fi-ta-image {
    justify-content: center !important;
    text-align: center !important;
}
@media (min-width: 1100px) {
    .fi-ta-content-ctn {
        overflow-x: hidden !important;
    }
}
/* Jerarquía visual clara en vistas de detalle / Infolist (Ver) */
.fi-in-entry-label,
.fi-in-entry-wrp-label,
.fi-in-entry-wrp dt {
    font-size: 0.7rem !important;
    font-weight: 600 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.045em !important;
    color: #64748b !important;
}
.dark .fi-in-entry-label,
.dark .fi-in-entry-wrp-label,
.dark .fi-in-entry-wrp dt {
    color: #94a3b8 !important;
}
.fi-in-entry-content,
.fi-in-entry-wrp dd,
.fi-in-text {
    font-size: 0.9rem !important;
    font-weight: 600 !important;
    color: #0f172a !important;
}
.dark .fi-in-entry-content,
.dark .fi-in-entry-wrp dd,
.dark .fi-in-text {
    color: #f1f5f9 !important;
}
/* Fila Tipo | Categoría en Editar/Crear producto: Tipo compacto y Categoría con ancho restante */
.prod-type-cat-row {
    grid-template-columns: 124px minmax(0, 1fr) !important;
}
.prod-type-cat-row > * {
    min-width: 0 !important;
}
.prod-type-cat-row .fi-input-wrp-suffix,
.prod-type-cat-row .fi-input-wrp-actions {
    padding-left: 0 !important;
    padding-right: 0 !important;
}
.prod-type-cat-row .fi-input-wrp-suffix button,
.prod-type-cat-row .fi-input-wrp-actions button {
    padding-left: 6px !important;
    padding-right: 6px !important;
    min-width: 28px !important;
}
.prod-type-cat-row .fi-select-input-value-label,
.prod-type-cat-row .fi-select-input-btn span,
.prod-type-cat-row .choices__item {
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
/* Compactar bloque de Imagen en Editar/Crear producto (varias por fila + zoom) */
.prod-compact-image .filepond--root {
    margin-bottom: 0 !important;
}
.prod-compact-image .filepond--drop-label {
    min-height: 2.25rem !important;
}
.prod-compact-image .filepond--drop-label label {
    padding: 0.35rem 0.5rem !important;
    font-size: 0.78rem !important;
}
.prod-compact-image .filepond--list {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 0.5rem !important;
    padding: 0.25rem 0 !important;
}
.prod-compact-image .filepond--item {
    position: relative !important;
    transform: none !important;
    width: calc(33.333% - 0.35rem) !important;
    height: 110px !important;
    margin: 0 !important;
}
.prod-compact-image .filepond--file-info {
    display: none !important;
}
.prod-compact-image .filepond--image-preview-wrapper {
    cursor: zoom-in !important;
}
.prod-compact-image .filepond--action-remove-item,
.prod-compact-image .filepond--action-process-item {
    transform: scale(0.85) !important;
}
.prod-compact-image .filepond--image-preview-overlay {
    opacity: 0.35 !important;
}
/* === Adaptabilidad global para Tabletas y Móviles === */
@media (max-width: 1023px) {
    .fi-header {
        flex-wrap: wrap !important;
        gap: 0.65rem !important;
    }
    .fi-header > div:first-child {
        flex: 1 1 100% !important;
        min-width: 0 !important;
    }
    .fi-header .fi-header-actions-ctn,
    .fi-header .fi-ac {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 0.4rem !important;
        width: 100% !important;
    }
    .fi-tabs {
        overflow-x: auto !important;
        overflow-y: hidden !important;
        flex-wrap: nowrap !important;
        -webkit-overflow-scrolling: touch !important;
        scrollbar-width: thin !important;
        max-width: 100% !important;
    }
    .fi-tabs > * {
        flex-shrink: 0 !important;
    }
    .fi-ta-content-ctn,
    .fi-ta-content {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
        max-width: 100% !important;
    }
    .fi-ta-header-toolbar {
        flex-wrap: wrap !important;
        gap: 0.5rem !important;
    }
    .fi-ta-search-field {
        flex: 1 1 180px !important;
        min-width: 0 !important;
    }
    .fi-ta-table tbody td.fi-ta-cell .fi-ta-text,
    .fi-ta-table thead th.fi-ta-header-cell {
        font-size: 0.8125rem !important;
    }
}
/* Mantener las tablas dentro de modales SIEMPRE como tablas (ajustadas al modal en PC y con scroll horizontal en móviles) */
.fi-modal .fi-fo-table-repeater,
.fi-modal .fi-ta-content-ctn,
.fi-modal .fi-ta-content {
    overflow-x: auto !important;
    -webkit-overflow-scrolling: touch !important;
    max-width: 100% !important;
    width: 100% !important;
}
.fi-modal .fi-fo-table-repeater > table {
    display: table !important;
    width: 100% !important;
    min-width: 0 !important;
    table-layout: auto !important;
    border-collapse: collapse !important;
}
.fi-modal .fi-fo-table-repeater > table > thead {
    display: table-header-group !important;
}
.fi-modal .fi-fo-table-repeater > table > tbody {
    display: table-row-group !important;
}
.fi-modal .fi-fo-table-repeater > table > tbody > tr {
    display: table-row !important;
    padding: 0 !important;
    gap: 0 !important;
}
.fi-modal .fi-fo-table-repeater > table > thead > tr > th {
    display: table-cell !important;
    padding: 0.45rem 0.6rem !important;
    vertical-align: middle !important;
    white-space: nowrap !important;
}
.fi-modal .fi-fo-table-repeater > table > tbody > tr > td {
    display: table-cell !important;
    padding: 0.4rem 0.6rem !important;
    vertical-align: middle !important;
    white-space: normal !important;
}
.fi-modal .fi-fo-table-repeater > table > thead > tr > th.fi-hidden,
.fi-modal .fi-fo-table-repeater > table > tbody > tr > td.fi-hidden {
    display: none !important;
}
.fi-modal .fi-fo-table-repeater > table > tbody > tr > td .fi-fo-field-label-content,
.fi-modal .fi-fo-table-repeater > table > tbody > tr > td .fi-in-entry-label-content {
    display: none !important;
}
.fi-modal .fi-fo-table-repeater > table > tbody > tr > td .fi-fo-field,
.fi-modal .fi-fo-table-repeater > table > tbody > tr > td .fi-in-entry {
    row-gap: 0 !important;
}
.fi-modal .fi-fo-table-repeater > table > tbody > tr > td .fi-input-wrp {
    min-width: 78px !important;
}
.fi-modal .fi-fo-table-repeater > table .fi-fo-table-repeater-actions {
    padding: 0.25rem 0.4rem !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    column-gap: 0.35rem !important;
    white-space: nowrap !important;
}
@media (max-width: 639px) {
    .fi-modal .fi-fo-table-repeater > table {
        min-width: 480px !important;
    }
}
@media (max-width: 639px) {
    .fi-header > div:first-child {
        display: flex !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 0.25rem !important;
    }
    .fi-header .fi-header-heading {
        font-size: 1.25rem !important;
        line-height: 1.5rem !important;
        max-width: 100% !important;
        white-space: normal !important;
    }
    .fi-header .fi-breadcrumbs {
        border-left: none !important;
        padding-left: 0 !important;
        max-width: 100% !important;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }
    .fi-header .fi-breadcrumbs-list {
        flex-wrap: nowrap !important;
        white-space: nowrap !important;
    }
    .fi-header .fi-header-actions-ctn .fi-btn {
        font-size: 0.78rem !important;
        padding: 0.4rem 0.65rem !important;
    }
    .fi-section-content-ctn > .fi-section-content {
        padding: 0.75rem !important;
    }
    .fi-ta-table {
        font-size: 0.78rem !important;
    }
    .fi-ta-table thead tr > th.fi-ta-header-cell:first-child,
    .fi-ta-table tbody tr > td.fi-ta-cell:first-child,
    .fi-ta-table thead tr > th.fi-ta-selection-cell:first-child,
    .fi-ta-table tbody tr > td.fi-ta-selection-cell:first-child,
    .fi-ta-table thead tr > th.fi-ta-header-cell:not(.fi-ta-selection-cell):first-child,
    .fi-ta-table tbody tr > td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell):first-child {
        padding-left: 0.75rem !important;
    }
    .fi-ta-table thead tr > th.fi-ta-header-cell:last-child,
    .fi-ta-table tbody tr > td.fi-ta-cell:last-child,
    .fi-ta-table thead tr > th.fi-ta-actions-cell:last-child,
    .fi-ta-table tbody tr > td.fi-ta-actions-cell:last-child,
    .fi-ta-table thead tr > th.fi-ta-header-cell:not(.fi-ta-selection-cell):last-child,
    .fi-ta-table tbody tr > td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-actions-cell):last-child {
        padding-right: 0.75rem !important;
    }
    .fi-ta-table tbody td.fi-ta-cell .fi-ta-image img {
        height: 1.5rem !important;
        width: 1.5rem !important;
    }
    .fi-ta-pagination {
        flex-wrap: wrap !important;
        gap: 0.5rem !important;
        justify-content: center !important;
    }
    .prod-compact-image .filepond--item {
        width: calc(50% - 0.25rem) !important;
        height: 96px !important;
    }
    .fi-modal-window {
        max-width: calc(100vw - 1rem) !important;
        width: calc(100vw - 1rem) !important;
        margin: 0.5rem !important;
        max-height: 90dvh !important;
    }
    .fi-modal-content {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }
    .fi-modal-footer-actions {
        flex-wrap: wrap !important;
        gap: 0.4rem !important;
    }
    .fi-sub-navigation-sidebar,
    .fi-page-sub-navigation-sidebar-ctn {
        max-width: 100% !important;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }
}
@media (max-width: 479px) {
    .prod-type-cat-row {
        grid-template-columns: 1fr !important;
    }
}
</style>
HTML),
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            static fn () => new HtmlString(<<<'HTML'
<script>
(function () {
    const exactMap = {
        'Configurations': 'Configuraciones',
        'Configuration': 'Configuración',
        'Products': 'Productos',
        'Product': 'Producto',
        'Operations': 'Operaciones',
        'Operation': 'Operación',
        'Reporting': 'Informes',
        'Reportings': 'Informes',
        'Plugin Settings': 'Ajustes del módulo',
        'PluginSettings': 'Ajustes del módulo',
        'Settings': 'Ajustes',
        'Orders': 'Pedidos',
        'Order': 'Pedido',
        'Customers': 'Clientes',
        'Customer': 'Cliente',
        'Vendors': 'Proveedores',
        'Vendor': 'Proveedor',
        'Accounting': 'Contabilidad',
        'To Invoice': 'Por facturar',
        'Maintenance': 'Mantenimiento',
        'Applications': 'Postulaciones',
        'Management': 'Gestión',
        'My Time': 'Mi tiempo',
        'Overview': 'Resumen',
        'Account': 'Cuenta',
        'Warehouses': 'Almacenes',
        'Warehouse': 'Almacén',
        'Categories': 'Categorías',
        'Category': 'Categoría',
        'Product Categories': 'Categorías',
        'Attributes': 'Atributos',
        'Attribute': 'Atributo',
        'Product Attributes': 'Atributos',
        'Packagings': 'Empaques',
        'Packaging': 'Empaque',
        'Locations': 'Ubicaciones',
        'Location': 'Ubicación',
        'Operation Types': 'Tipos de operación',
        'Operation Type': 'Tipo de operación',
        'Package Types': 'Tipos de paquete',
        'Package Type': 'Tipo de paquete',
        'Putaway Rules': 'Reglas de almacenamiento',
        'Putaway Rule': 'Regla de almacenamiento',
        'Routes': 'Rutas',
        'Route': 'Ruta',
        'Rules': 'Reglas',
        'Rule': 'Regla',
        'Storage Categories': 'Categorías de almacenamiento',
        'Storage Category': 'Categoría de almacenamiento',
        'Deliveries': 'Entregas',
        'Delivery': 'Entrega',
        'Dropships': 'Envíos directos',
        'Dropship': 'Envío directo',
        'Internals': 'Transferencias internas',
        'Internal': 'Interno',
        'Quantities': 'Cantidades',
        'Quantity': 'Cantidad',
        'Receipts': 'Recepciones',
        'Receipt': 'Recepción',
        'Replenishments': 'Reposiciones',
        'Replenishment': 'Reposición',
        'Scraps': 'Desechos',
        'Scrap': 'Desecho',
        'Lots': 'Lotes',
        'Lot': 'Lote',
        'Packages': 'Paquetes',
        'Package': 'Paquete',
        'Moves': 'Movimientos',
        'Move': 'Movimiento',
        'Variants': 'Variantes',
        'Variant': 'Variante',
        'Manage Variants': 'Variantes',
        'Manage Attributes': 'Atributos',
        'Goods': 'Productos',
        'Service': 'Servicio',
        'Services': 'Servicios',
        'Consumable': 'Consumibles',
        'Expenses': 'Gastos',
        'Saleable': 'Vendibles',
        'Reference': 'Código',
    };

    const translateNode = (el) => {
        if (!el || !el.childNodes) return;
        for (const node of el.childNodes) {
            if (node.nodeType !== Node.TEXT_NODE) continue;
            const raw = node.nodeValue || '';
            const trimmed = raw.trim();
            if (!trimmed) continue;
            if (exactMap[trimmed]) {
                node.nodeValue = raw.replace(trimmed, exactMap[trimmed]);
                continue;
            }
            if (trimmed.includes('Administrar Variants')) {
                node.nodeValue = raw.replace('Administrar Variants', 'Administrar Variantes');
            } else if (trimmed.includes('Vista de Variants')) {
                node.nodeValue = raw.replace('Vista de Variants', 'Vista de Variantes');
            }
        }
    };

    const applyTranslations = () => {
        document.querySelectorAll(
            '.fi-breadcrumbs a, .fi-breadcrumbs span, .fi-header-heading, .fi-modal-heading, .fi-sidebar-item-label, .fi-topbar-item-label'
        ).forEach(translateNode);
    };

    let scheduled = false;
    const schedule = () => {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(() => {
            scheduled = false;
            applyTranslations();
        });
    };

    document.addEventListener('DOMContentLoaded', applyTranslations);
    document.addEventListener('livewire:navigated', applyTranslations);
    document.addEventListener('livewire:init', () => {
        if (window.Livewire && typeof window.Livewire.hook === 'function') {
            window.Livewire.hook('morph.updated', schedule);
        }
    });

    const observer = new MutationObserver(schedule);
    if (document.body) {
        observer.observe(document.body, { childList: true, subtree: true });
        applyTranslations();
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            observer.observe(document.body, { childList: true, subtree: true });
        });
    }

    // Mover botones Guardar/Crear y Cancelar al encabezado junto a Borrar en todos los formularios de edición/creación (Filament v4 + v3)
    function placeHeaderFormActions() {
        const page = document.querySelector('.fi-page');
        if (!page) return;
        const form = page.querySelector('form.fi-sc-form, form.fi-form, .fi-page-content form');
        if (!form) return;

        // No tocar formularios dentro de modales
        if (form.closest('.fi-modal')) return;

        const formActions = form.querySelector('.fi-sc-actions, .fi-form-actions');
        if (!formActions) return;

        const header = page.querySelector('.fi-header');
        if (!header) return;

        let actionsCtn = header.querySelector('.fi-header-actions-ctn .fi-ac, .fi-header-actions-ctn');
        if (!actionsCtn) {
            const ctn = document.createElement('div');
            ctn.className = 'fi-header-actions-ctn';
            const inner = document.createElement('div');
            inner.className = 'fi-ac fi-align-end';
            ctn.appendChild(inner);
            header.appendChild(ctn);
            actionsCtn = inner;
        }

        const acGroup = formActions.querySelector('.fi-ac') || formActions;
        const buttons = Array.from(acGroup.querySelectorAll(':scope > button, :scope > a'));
        if (!buttons.length) return;

        if (!form.id) {
            form.id = 'saas-page-form-' + Math.random().toString(36).slice(2, 8);
        }

        // Insertar al inicio de la barra derecha (antes de Borrar)
        let slot = actionsCtn.querySelector('.saas-header-form-actions');
        if (!slot) {
            slot = document.createElement('div');
            slot.className = 'saas-header-form-actions';
            slot.style.cssText = 'display:inline-flex; align-items:center; gap:0.5rem; flex-wrap:wrap;';
            actionsCtn.insertBefore(slot, actionsCtn.firstChild);
        }

        buttons.forEach((btn) => {
            if (btn.tagName === 'BUTTON' && btn.getAttribute('type') === 'submit') {
                btn.setAttribute('form', form.id);
            }
            if (btn.parentNode !== slot) {
                slot.appendChild(btn);
            }
        });

        const wrapper = formActions.closest('.fi-grid-col') || formActions;
        wrapper.style.display = 'none';
    }

    document.addEventListener('DOMContentLoaded', placeHeaderFormActions);
    document.addEventListener('livewire:navigated', placeHeaderFormActions);
    document.addEventListener('livewire:init', () => {
        if (window.Livewire && typeof window.Livewire.hook === 'function') {
            window.Livewire.hook('morph.updated', placeHeaderFormActions);
        }
    });
    placeHeaderFormActions();
})();
</script>
HTML),
        );

        // Aplicar columnas guardadas en BD al montar la tabla (y resincronizar si cambió la configuración global/tenant)
        Livewire::listen('mount', function ($component): void {
            if (! method_exists($component, 'getTableColumnsSessionKey')) {
                return;
            }

            try {
                $tenantId = TableColumnManagerService::resolveCurrentTenantId();
                $tableKey = TableColumnManagerService::resolveCanonicalTableKey(get_class($component));
                $saved = TableColumnManagerService::getEffectiveConfig($tableKey, $tenantId);

                if ($saved && ! empty($saved->columns_state)) {
                    $sessionKey = $component->getTableColumnsSessionKey();
                    $hashKey = $sessionKey . '__saas_hash';
                    $currentHash = md5(json_encode($saved->columns_state) . '|' . ($saved->was_reordered ? '1' : '0') . '|' . $saved->updated_at);

                    if (! session()->has($sessionKey) || session()->get($hashKey) !== $currentHash) {
                        $merged = TableColumnManagerService::mergeWithDefault(
                            $saved->columns_state,
                            $component->getDefaultTableColumnState()
                        );
                        $component->applyTableColumnManager($merged, (bool) $saved->was_reordered);
                        session()->put($hashKey, $currentHash);
                    }
                }
            } catch (\Throwable) {
            }
        });

        // Limpiar celdas numéricas de Productos (quitar US$/Units de celdas y mostrar moneda dinámica en el título)
        Livewire::listen('render', function ($component): void {
            if (
                class_exists(\Webkul\Security\Filament\Clusters\Settings\Pages\ManageCurrency::class)
                && $component instanceof \Webkul\Security\Filament\Clusters\Settings\Pages\ManageCurrency
            ) {
                $this->applyCurrencySelectOptions($component);

                return;
            }

            if (! method_exists($component, 'getTable')) {
                return;
            }

            try {
                if (method_exists($component, 'getTableColumnsSessionKey')) {
                    app()->instance('saas.activeTableComponent', $component);
                }

                // Cargar o resincronizar columnas guardadas en BD cuando cambia la configuración canónica (global o tenant)
                if (method_exists($component, 'getTableColumnsSessionKey')) {
                    $tenantId = TableColumnManagerService::resolveCurrentTenantId();
                    $tableKey = TableColumnManagerService::resolveCanonicalTableKey(get_class($component));
                    $saved = TableColumnManagerService::getEffectiveConfig($tableKey, $tenantId);

                    if ($saved && ! empty($saved->columns_state)) {
                        $sessionKey = $component->getTableColumnsSessionKey();
                        $hashKey = $sessionKey . '__saas_hash';
                        $currentHash = md5(json_encode($saved->columns_state) . '|' . ($saved->was_reordered ? '1' : '0') . '|' . $saved->updated_at);

                        if (! session()->has($sessionKey) || session()->get($hashKey) !== $currentHash) {
                            $merged = TableColumnManagerService::mergeWithDefault(
                                $saved->columns_state,
                                $component->getDefaultTableColumnState()
                            );
                            $component->applyTableColumnManager($merged, (bool) $saved->was_reordered);
                            session()->put($hashKey, $currentHash);
                        }
                    }
                }

                $table = $component->getTable();

                // Aplicar ocultamiento estricto (isHidden) definido en SuperAdmin -> Columnas por Defecto
                if (method_exists($component, 'getTableColumnsSessionKey')) {
                    try {
                        $canonicalKey = TableColumnManagerService::resolveCanonicalTableKey(get_class($component));
                        $globalCfg = TableColumnManagerService::getEffectiveConfig($canonicalKey, null);
                        if ($globalCfg && ! empty($globalCfg->columns_state)) {
                            $hiddenNames = [];
                            foreach ($globalCfg->columns_state as $colState) {
                                if (! empty($colState['isHidden']) && ! empty($colState['name'])) {
                                    $hiddenNames[] = (string) $colState['name'];
                                }
                            }
                            if (! empty($hiddenNames)) {
                                foreach ($table->getColumns() as $colObj) {
                                    if (in_array($colObj->getName(), $hiddenNames, true)) {
                                        $colObj->hidden(true)->toggleable(false);
                                    }
                                }
                                if (isset($component->tableColumns) && is_array($component->tableColumns)) {
                                    $component->tableColumns = array_values(array_filter(
                                        $component->tableColumns,
                                        fn ($c): bool => ! in_array((string) ($c['name'] ?? ''), $hiddenNames, true)
                                    ));
                                    session()->put($component->getTableColumnsSessionKey(), $component->tableColumns);
                                }
                            }
                        }
                    } catch (\Throwable) {
                    }
                }

                $currency = null;
                if (class_exists(\Webkul\Security\Settings\CurrencySettings::class) && class_exists(\Webkul\Support\Models\Currency::class)) {
                    try {
                        $defaultCurrencyId = app(\Webkul\Security\Settings\CurrencySettings::class)->default_currency_id;
                        if ($defaultCurrencyId) {
                            $currency = \Webkul\Support\Models\Currency::where('id', $defaultCurrencyId)->first(['name', 'symbol']);
                        }
                    } catch (\Throwable) {
                    }
                }
                if (! $currency && class_exists(\Webkul\Support\Services\CompanyContext::class)) {
                    $currency = app(\Webkul\Support\Services\CompanyContext::class)->currentCompany()?->currency;
                }
                if (! $currency && class_exists(\Webkul\Support\Models\Company::class)) {
                    $currency = \Webkul\Support\Models\Company::with('currency')->orderBy('id')->first()?->currency;
                }

                $currencyCode = $currency?->name ?: config('app.currency', 'USD');
                $currencySymbol = $currency?->symbol ?: $currencyCode;
                $isProductTable = is_a($table->getModel(), \Webkul\Product\Models\Product::class, true);

                foreach ($table->getColumns() as $column) {
                    if (
                        ! $column instanceof TextColumn
                        && ! $column instanceof \Filament\Tables\Columns\ImageColumn
                        && ! $column instanceof \Filament\Tables\Columns\ViewColumn
                    ) {
                        continue;
                    }

                    $name = $column->getName();
                    $baseLabel = (string) $column->getLabel();
                    $lowerLabel = mb_strtolower(trim($baseLabel));

                    $uniformCompactStyle = 'width: 1%; padding-left: 6px; padding-right: 6px; white-space: nowrap; text-align: center;';
                    $moneyStyle = 'width: 1%; min-width: 118px; padding-left: 14px; padding-right: 14px; white-space: nowrap; text-align: center;';
                    $moneyColNames = [
                        'price', 'cost', 'unit_price', 'cost_price', 'list_price', 'standard_price',
                        'total_costo', 'total_venta', 'amount_total', 'amount_untaxed', 'amount_tax',
                        'amount_residual', 'amount_paid', 'amount_return', 'price_total', 'price_subtotal',
                    ];

                    // Abreviar y unificar etiquetas globalmente en TODOS los módulos del sistema
                    if ($name === 'images' || in_array($lowerLabel, ['imágenes', 'imagenes', 'imagen'], true)) {
                        $column
                            ->label('Img')
                            ->alignment(Alignment::Center)
                            ->extraHeaderAttributes(['style' => $uniformCompactStyle, 'title' => 'Imágenes'])
                            ->extraCellAttributes(['style' => $uniformCompactStyle]);
                    } elseif ($name === 'on_hand' || in_array($lowerLabel, ['disponible', 'cantidad disponible'], true)) {
                        $column
                            ->label('Disp.')
                            ->suffix(null)
                            ->alignment(Alignment::Center)
                            ->extraHeaderAttributes(['style' => $uniformCompactStyle, 'title' => 'Disponible'])
                            ->extraCellAttributes(['style' => $uniformCompactStyle]);
                    } elseif ($name === 'forecasted' || $lowerLabel === 'previsto') {
                        $column
                            ->label('Prev.')
                            ->suffix(null)
                            ->alignment(Alignment::Center)
                            ->extraHeaderAttributes(['style' => $uniformCompactStyle, 'title' => 'Previsto'])
                            ->extraCellAttributes(['style' => $uniformCompactStyle]);
                    } elseif ($name === 'barcode' || in_array($lowerLabel, ['código de barras', 'codigo de barras', 'barcode', 'barras', 'cod. barras'], true)) {
                        $column
                            ->label('Cod. Barras')
                            ->alignment(Alignment::Center)
                            ->extraHeaderAttributes(['style' => $uniformCompactStyle, 'title' => 'Código de barras'])
                            ->extraCellAttributes(['style' => $uniformCompactStyle]);
                    } elseif ($name === 'combinations' || $lowerLabel === 'valores de variante') {
                        $column
                            ->label('Variante')
                            ->extraHeaderAttributes(['style' => 'width: 1%; padding-left: 6px; padding-right: 6px; white-space: nowrap;', 'title' => 'Valores de variante'])
                            ->extraCellAttributes(['style' => 'width: 1%; padding-left: 6px; padding-right: 6px; white-space: nowrap;']);
                    } elseif ($name === 'code' || in_array($lowerLabel, ['código', 'codigo'], true) || ($isProductTable && $name === 'reference')) {
                        $column
                            ->label('Cod')
                            ->alignment(Alignment::Center)
                            ->extraHeaderAttributes(['style' => $uniformCompactStyle, 'title' => 'Código'])
                            ->extraCellAttributes(['style' => $uniformCompactStyle]);
                    } elseif ($name === 'reference' && ! $isProductTable) {
                        $refLabel = trim($baseLabel) !== '' ? trim($baseLabel) : 'Referencia';
                        $column
                            ->label($refLabel)
                            ->alignment(Alignment::Center)
                            ->extraHeaderAttributes(['style' => $uniformCompactStyle, 'title' => $refLabel])
                            ->extraCellAttributes(['style' => $uniformCompactStyle]);
                    } elseif ($name === 'payment_state' || $lowerLabel === 'payment state') {
                        $column->label('Estado de pago');
                    } elseif ($name === 'role_badge' || $lowerLabel === 'role badge') {
                        $column->label('Rol');
                    } elseif (in_array($name, ['price', 'cost'], true)) {
                        $cleanLabel = $name === 'cost' ? 'Costo' : 'Precio';
                        $column
                            ->label("{$cleanLabel} {$currencySymbol}")
                            ->suffix(null)
                            ->alignment(Alignment::Center)
                            ->extraHeaderAttributes(['class' => 'saas-money-col', 'style' => $moneyStyle], merge: true)
                            ->extraCellAttributes(['class' => 'saas-money-col', 'style' => $moneyStyle], merge: true);

                        if ($isProductTable) {
                            $column->formatStateUsing(function ($state, $record) use ($name): string {
                                if ($record && ! $record->parent_id && method_exists($record, 'variants')) {
                                    $variants = $record->relationLoaded('variants') ? $record->variants : $record->variants()->get([$name]);
                                    if ($variants->isNotEmpty()) {
                                        $values = $variants
                                            ->pluck($name)
                                            ->filter(fn ($v): bool => $v !== null && $v !== '')
                                            ->map(fn ($v): float => (float) $v);
                                        if ($values->isNotEmpty()) {
                                            $min = $values->min();
                                            $max = $values->max();

                                            return abs($min - $max) > 0.0001
                                                ? number_format($min, 2, '.', ',').' – '.number_format($max, 2, '.', ',')
                                                : number_format($min, 2, '.', ',');
                                        }
                                    }
                                }

                                return ($state === null || $state === '') ? '—' : number_format((float) $state, 2, '.', ',');
                            });
                        }
                    } elseif (in_array($name, $moneyColNames, true)) {
                        $updatedLabel = $baseLabel;
                        if ($currencyCode && str_contains($updatedLabel, "({$currencyCode})")) {
                            $updatedLabel = str_replace("({$currencyCode})", $currencySymbol, $updatedLabel);
                        } elseif ($currencySymbol && str_contains($updatedLabel, "({$currencySymbol})")) {
                            $updatedLabel = str_replace("({$currencySymbol})", $currencySymbol, $updatedLabel);
                        }
                        $column
                            ->label($updatedLabel)
                            ->extraHeaderAttributes(['class' => 'saas-money-col', 'style' => $moneyStyle], merge: true)
                            ->extraCellAttributes(['class' => 'saas-money-col', 'style' => $moneyStyle], merge: true);
                    } elseif ($name === 'variants_count') {
                        $column
                            ->alignment(Alignment::Center)
                            ->extraHeaderAttributes(['style' => $uniformCompactStyle])
                            ->extraCellAttributes(['style' => $uniformCompactStyle]);
                    } elseif ($name === 'is_favorite') {
                        $column
                            ->alignment(Alignment::Center)
                            ->extraHeaderAttributes(['style' => $uniformCompactStyle, 'title' => 'Favorito'])
                            ->extraCellAttributes(['style' => $uniformCompactStyle]);
                    } elseif ($isProductTable && $name === 'name') {
                        $column
                            ->limit(42)
                            ->tooltip(fn ($record): ?string => $record?->name)
                            ->extraCellAttributes(['style' => 'max-width: 280px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;']);
                    } elseif ($name === 'category.name') {
                        $column
                            ->alignment(Alignment::Center)
                            ->extraHeaderAttributes(['style' => $uniformCompactStyle])
                            ->extraCellAttributes(['style' => $uniformCompactStyle]);
                    } elseif ($currencyCode && str_contains($baseLabel, "({$currencyCode})")) {
                        $column->label(str_replace("({$currencyCode})", $currencySymbol, $baseLabel));
                    } elseif ($currencySymbol && str_contains($baseLabel, "({$currencySymbol})")) {
                        $column->label(str_replace("({$currencySymbol})", $currencySymbol, $baseLabel));
                    }
                }

                // Sincronizar etiquetas normalizadas dentro del Gestor de Columnas (tableColumns)
                if (method_exists($component, 'getTableColumnsSessionKey') && isset($component->tableColumns) && is_array($component->tableColumns)) {
                    $changed = false;
                    $compKey = TableColumnManagerService::resolveCanonicalTableKey(get_class($component));
                    foreach ($component->tableColumns as $idx => $colState) {
                        if (! is_array($colState) || empty($colState['name']) || ! isset($colState['label'])) {
                            continue;
                        }
                        $normalized = TableColumnManagerService::normalizeColumnLabel(
                            (string) $colState['name'],
                            (string) $colState['label'],
                            $currencySymbol,
                            $compKey
                        );
                        if ($normalized !== $colState['label']) {
                            $component->tableColumns[$idx]['label'] = $normalized;
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        session()->put($component->getTableColumnsSessionKey(), $component->tableColumns);
                    }
                }
            } catch (\Throwable) {
                // Ignorar si el componente aún no ha inicializado su tabla
            }
        });

        // Rutas de login central único y gestión de sesión multi-tenant
        Route::middleware('web')->group(function (): void {
            Route::get('/login', [CentralLoginController::class, 'showLogin'])->name('saas.login');
            Route::post('/login', [CentralLoginController::class, 'login'])->name('saas.login.submit');
            Route::get('/saas/select-tenant', [CentralLoginController::class, 'showSelectTenant'])->name('saas.select-tenant');
            Route::post('/saas/select-tenant', [CentralLoginController::class, 'selectTenant'])->name('saas.select-tenant.submit');
            Route::match(['get', 'post'], '/saas/logout', [CentralLoginController::class, 'logout'])->name('saas.logout');
            Route::get('/saas/impersonate', [ImpersonationController::class, 'consume'])->name('saas.impersonate');
            Route::get('/saas/storage/{path}', function (string $path) {
                if (str_contains($path, '..')) {
                    abort(404);
                }

                $disk = Storage::disk('public');
                if ($disk->exists($path)) {
                    return response()->file($disk->path($path));
                }

                $fallback = storage_path('app/public/' . ltrim($path, '/'));
                if (is_file($fallback)) {
                    return response()->file($fallback);
                }

                abort(404);
            })->where('path', '.*')->name('saas.storage');
            Route::post('/saas/tables/set-global-default', function (Request $request) {
                $tenantId = TableColumnManagerService::resolveCurrentTenantId();
                if (! TableColumnManagerService::isBaseCompany($tenantId)) {
                    abort(403);
                }

                $tableKey = (string) $request->input('table_key');
                $sessionKey = (string) $request->input('session_key');
                $reorderedKey = (string) $request->input('reordered_key');
                $tableLabel = (string) $request->input('table_label');

                $columnsState = session()->get($sessionKey);
                $wasReordered = (bool) session()->get($reorderedKey, false);

                if (is_array($columnsState) && ! empty($columnsState)) {
                    TableColumnManagerService::saveForTenant($tableKey, null, $columnsState, $wasReordered, $tableLabel);
                } elseif ($existing = TableColumnManagerService::getEffectiveConfig($tableKey, $tenantId)) {
                    TableColumnManagerService::saveForTenant($tableKey, null, $existing->columns_state, (bool) $existing->was_reordered, $tableLabel);
                }

                Notification::make()
                    ->title('Default Global guardado')
                    ->body('Todas las empresas nuevas o al resetear usarán este orden de columnas.')
                    ->success()
                    ->send();

                return back();
            })->name('saas.tables.set-global-default');
        });

        // Registrar middleware de resolución de inquilinos al principio del ciclo HTTP
        if (! $this->app->runningInConsole()) {
            $kernel = $this->app->make(Kernel::class);
            if (method_exists($kernel, 'prependMiddleware')) {
                $kernel->prependMiddleware(IdentifyTenant::class);
            }
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                CreateSuperAdminCommand::class,
                MigrateTenantsCommand::class,
            ]);
        }

        if (! $this->app->runningInConsole()) {
            View::composer('support::filament.clusters.settings.pages.branding-palettes', function ($view): void {
                $data = $view->getData();
                $palettes = $data['palettes'] ?? [];
                $extra = self::getExtraBrandingPalettes();
                $merged = array_merge($palettes, $extra);
                $view->with('palettes', $merged);

                if (empty($data['selected'])) {
                    $livewire = app('livewire')->current();
                    if ($livewire && property_exists($livewire, 'data') && is_array($livewire->data)) {
                        $fields = ['primary_color', 'gray_color', 'danger_color', 'info_color', 'success_color', 'warning_color'];
                        $current = [];
                        foreach ($fields as $f) {
                            $current[$f] = strtolower((string) ($livewire->data[$f] ?? ''));
                        }
                        foreach ($extra as $key => $palette) {
                            $cmp = array_map('strtolower', $palette['colors']);
                            if ($cmp === $current) {
                                $view->with('selected', $key);
                                break;
                            }
                        }
                    }
                }
            });

            View::composer('filament-panels::components.logo', function (): void {
                $panel = Filament::getCurrentPanel();
                if (! $panel || $panel->getId() === 'super-admin') {
                    return;
                }

                try {
                    $avatar = DB::table('companies')
                        ->join('partners_partners', 'companies.partner_id', '=', 'partners_partners.id')
                        ->whereNotNull('partners_partners.avatar')
                        ->orderBy('companies.id')
                        ->value('partners_partners.avatar');

                    if ($avatar) {
                        $clean = ltrim($avatar, '/');
                        if (Storage::disk('public')->exists($clean)) {
                            $url = Storage::disk('public')->url($clean);
                            $panel->brandLogo($url);
                            $panel->darkModeBrandLogo($url);
                        } elseif (is_file(public_path('storage/' . $clean))) {
                            $url = asset('storage/' . $clean);
                            $panel->brandLogo($url);
                            $panel->darkModeBrandLogo($url);
                        }
                    }
                } catch (\Throwable) {
                }
            });
        }
    }

    public static function getExtraBrandingPalettes(): array
    {
        return [
            'graphite' => [
                'name' => 'Grafito Sobrio',
                'colors' => [
                    'primary_color' => '#3f3f46',
                    'gray_color' => '#27272a',
                    'danger_color' => '#dc2626',
                    'info_color' => '#2563eb',
                    'success_color' => '#16a34a',
                    'warning_color' => '#d97706',
                ],
            ],
            'obsidian' => [
                'name' => 'Obsidiana Azul',
                'colors' => [
                    'primary_color' => '#1d4ed8',
                    'gray_color' => '#1e293b',
                    'danger_color' => '#dc2626',
                    'info_color' => '#0284c7',
                    'success_color' => '#059669',
                    'warning_color' => '#d97706',
                ],
            ],
            'slate_dark' => [
                'name' => 'Pizarra Ejecutivo',
                'colors' => [
                    'primary_color' => '#334155',
                    'gray_color' => '#1f2937',
                    'danger_color' => '#b91c1c',
                    'info_color' => '#0369a1',
                    'success_color' => '#15803d',
                    'warning_color' => '#b45309',
                ],
            ],
            'carbon_steel' => [
                'name' => 'Acero Carbón',
                'colors' => [
                    'primary_color' => '#0f766e',
                    'gray_color' => '#18181b',
                    'danger_color' => '#e11d48',
                    'info_color' => '#0284c7',
                    'success_color' => '#10b981',
                    'warning_color' => '#d97706',
                ],
            ],
            'noir_minimal' => [
                'name' => 'Carbón Minimalista',
                'colors' => [
                    'primary_color' => '#27272a',
                    'gray_color' => '#171717',
                    'danger_color' => '#ef4444',
                    'info_color' => '#3b82f6',
                    'success_color' => '#22c55e',
                    'warning_color' => '#eab308',
                ],
            ],
        ];
    }

    protected function applyCurrencySelectOptions($component): void
    {
        try {
            if (! method_exists($component, 'getSchema') || ! class_exists(\Webkul\Support\Models\Currency::class)) {
                return;
            }

            $schema = $component->getSchema('form');
            if (! $schema) {
                return;
            }

            foreach ($schema->getFlatComponents(withHidden: true) as $field) {
                if (! $field instanceof Select || $field->getName() !== 'default_currency_id') {
                    continue;
                }

                $field->options(function () use ($component): array {
                    $selectedId = $component->data['default_currency_id'] ?? null;
                    if (! $selectedId && class_exists(\Webkul\Security\Settings\CurrencySettings::class)) {
                        try {
                            $selectedId = app(\Webkul\Security\Settings\CurrencySettings::class)->default_currency_id;
                        } catch (\Throwable) {
                        }
                    }

                    return \Webkul\Support\Models\Currency::query()
                        ->orderByDesc('active')
                        ->orderBy('id')
                        ->get()
                        ->sortByDesc(fn ($c) => (int) $c->id === (int) $selectedId ? 1 : 0)
                        ->unique(fn ($c) => strtoupper(trim((string) $c->name)))
                        ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                        ->mapWithKeys(function ($c): array {
                            $code = strtoupper(trim((string) $c->name));
                            $fullName = trim((string) ($c->full_name ?? ''));
                            $symbol = trim((string) ($c->symbol ?? ''));

                            $label = $code;
                            if ($fullName !== '') {
                                $label .= " — {$fullName}";
                            }
                            if ($symbol !== '' && $symbol !== $code) {
                                $label .= " ({$symbol})";
                            }

                            return [$c->id => $label];
                        })
                        ->all();
                });
            }
        } catch (\Throwable) {
        }
    }

    protected function configureCentralConnection(): void
    {
        $centralConfig = config('database.connections.pgsql');
        $centralConfig['database'] = env('SAAS_CENTRAL_DB', env('DB_DATABASE', 'aureuserp'));

        Config::set('database.connections.central', $centralConfig);
    }

    protected function configureSuperAdminAuth(): void
    {
        Config::set('auth.guards.super_admin', [
            'driver' => 'session',
            'provider' => 'super_admins',
        ]);

        Config::set('auth.providers.super_admins', [
            'driver' => 'eloquent',
            'model' => SuperAdmin::class,
        ]);
    }
}
