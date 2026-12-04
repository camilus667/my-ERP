<?php

namespace Aureus\SaasManager;

use Aureus\SaasManager\Console\Commands\CreateSuperAdminCommand;
use Aureus\SaasManager\Console\Commands\MigrateTenantsCommand;
use Aureus\SaasManager\Filament\Tenant\Pages\MyCompanyPage;
use Aureus\SaasManager\Filament\Tenant\Pages\RetailCreatePartner;
use Aureus\SaasManager\Filament\Tenant\Pages\RetailEditPartner;
use Aureus\SaasManager\Filament\Tenant\Pages\RetailListPartners;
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
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/saas.php', 'saas');

        if (class_exists(\Aureus\PosModern\PosModernServiceProvider::class)) {
            $this->app->register(\Aureus\PosModern\PosModernServiceProvider::class);
        }

        // Simplificar pestañas y formulario de Contactos para empresas retail
        if (class_exists(\Webkul\Contact\Filament\Resources\PartnerResource\Pages\ListPartners::class)) {
            $this->app->bind(
                \Webkul\Contact\Filament\Resources\PartnerResource\Pages\ListPartners::class,
                RetailListPartners::class,
            );
            $this->app->bind(
                \Webkul\Contact\Filament\Resources\PartnerResource\Pages\CreatePartner::class,
                RetailCreatePartner::class,
            );
            $this->app->bind(
                \Webkul\Contact\Filament\Resources\PartnerResource\Pages\EditPartner::class,
                RetailEditPartner::class,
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

                // Cargar columnas guardadas en BD si aún no están en la sesión actual
                if (method_exists($component, 'getTableColumnsSessionKey') && ! session()->has($component->getTableColumnsSessionKey())) {
                    $tenantId = TableColumnManagerService::resolveCurrentTenantId();
                    $tableKey = TableColumnManagerService::resolveCanonicalTableKey(get_class($component));
                    $saved = TableColumnManagerService::getEffectiveConfig($tableKey, $tenantId);

                    if ($saved && ! empty($saved->columns_state)) {
                        $merged = TableColumnManagerService::mergeWithDefault(
                            $saved->columns_state,
                            $component->getDefaultTableColumnState()
                        );
                        $component->applyTableColumnManager($merged, (bool) $saved->was_reordered);
                    }
                }

                $table = $component->getTable();
                if (! is_a($table->getModel(), \Webkul\Product\Models\Product::class, true)) {
                    return;
                }

                $currencyCode = null;
                if (class_exists(\Webkul\Security\Settings\CurrencySettings::class) && class_exists(\Webkul\Support\Models\Currency::class)) {
                    try {
                        $defaultCurrencyId = app(\Webkul\Security\Settings\CurrencySettings::class)->default_currency_id;
                        if ($defaultCurrencyId) {
                            $currencyCode = \Webkul\Support\Models\Currency::where('id', $defaultCurrencyId)->value('name');
                        }
                    } catch (\Throwable) {
                    }
                }
                if (! $currencyCode && class_exists(\Webkul\Support\Services\CompanyContext::class)) {
                    $currencyCode = app(\Webkul\Support\Services\CompanyContext::class)->currentCompany()?->currency?->name;
                }
                $currencyCode = $currencyCode ?: config('app.currency', 'USD');

                foreach ($table->getColumns() as $column) {
                    if (! $column instanceof TextColumn) {
                        continue;
                    }

                    $name = $column->getName();

                    if (in_array($name, ['price', 'cost'], true)) {
                        $column->numeric(decimalPlaces: 2)->suffix(null);

                        $baseLabel = (string) $column->getLabel();
                        if (! str_contains($baseLabel, "({$currencyCode})")) {
                            $column->label("{$baseLabel} ({$currencyCode})");
                        }
                    } elseif (in_array($name, ['on_hand', 'forecasted'], true)) {
                        $column->suffix(null);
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
