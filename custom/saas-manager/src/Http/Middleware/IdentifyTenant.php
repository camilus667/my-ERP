<?php

namespace Aureus\SaasManager\Http\Middleware;

use Aureus\SaasManager\Models\Tenant;
use Aureus\SaasManager\Services\SettingsVisibilityService;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    public const COOKIE_NAME = 'aureus_tenant';

    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $centralDomains = config('saas.central_domains', ['127.0.0.1', 'localhost']);

        $isLocalHost = in_array($host, ['127.0.0.1', 'localhost'], true);
        $isHttpsRequest = $request->isSecure()
            || (strtolower((string) $request->header('X-Forwarded-Proto', '')) === 'https')
            || str_contains((string) $request->header('CF-Visitor', ''), 'https');

        if (! $isLocalHost && ! $isHttpsRequest) {
            return redirect()->away('https://' . $request->getHttpHost() . $request->getRequestUri(), 301);
        }

        $scheme = $isHttpsRequest ? 'https' : $request->getScheme();
        $schemeAndHost = $scheme . '://' . $request->getHttpHost();
        Config::set('app.url', $schemeAndHost);
        Config::set('filesystems.disks.public.url', "{$schemeAndHost}/saas/storage");
        Storage::forgetDisk('public');

        // Unificar todos los logins en /login
        if ($request->isMethod('GET') && ($request->is('admin/login') || $request->is('pos/login') || $request->is('super-admin/login'))) {
            return redirect('/login');
        }

        // Unificar URL del POS en /pos (y redirigir /pos-modern y /pos/{id} hacia /pos)
        if ($request->isMethod('GET') && ! $request->boolean('classic')) {
            if ($request->is('pos-modern')) {
                $qs = $request->getQueryString();

                return redirect('/pos' . ($qs ? '?' . $qs : ''), 301);
            }
            if (preg_match('#^pos/(\d+)$#', $request->path(), $m)) {
                return redirect('/pos?config=' . $m[1]);
            }
        }

        $refererPath = (string) (parse_url((string) $request->headers->get('referer', ''), PHP_URL_PATH) ?? '');
        $isSuperAdminLivewire = str_starts_with($request->path(), 'livewire')
            && str_starts_with($refererPath, '/super-admin');

        // Rutas centrales: siempre usan la BD central (excluyendo /saas/storage/* que sirve archivos del inquilino)
        if ($isSuperAdminLivewire || $request->is('super-admin*') || $request->is('login') || $request->is('saas/select-tenant*') || $request->is('saas/logout') || $request->is('saas/impersonate*')) {
            return $next($request);
        }

        // 1. Buscar inquilino por dominio exacto o por subdominio
        $tenant = Tenant::where('domain', $host)->first();

        if (! $tenant && ! in_array($host, $centralDomains, true)) {
            $subdomain = explode('.', $host)[0] ?? null;
            if ($subdomain) {
                $tenant = Tenant::where('slug', $subdomain)->first();
            }
        }

        // 2. En dominio central (URL única), resolver inquilino desde cookie firmada
        if (! $tenant && in_array($host, $centralDomains, true)) {
            $slug = self::resolveSlugFromCookie($request);
            if ($slug) {
                $tenant = Tenant::where('slug', $slug)->first();
            }

            if (! $tenant) {
                return $next($request);
            }
        }

        if (! $tenant) {
            abort(404, 'Empresa no encontrada en la plataforma.');
        }

        if (! $tenant->isActive()) {
            return response()->view('saas-manager::suspended', [
                'tenant' => $tenant,
            ], 403);
        }

        self::activateTenant($tenant);

        if ($request->is('admin/settings')) {
            if (SettingsVisibilityService::isSlugDisabled('manage-tasks') || SettingsVisibilityService::isRetailEnabled('retail:company:compact')) {
                return redirect(SettingsVisibilityService::getFirstEnabledSettingPath());
            }
        }

        if ($request->is('admin/settings/*')) {
            $settingSlug = ltrim(substr($request->path(), strlen('admin/settings/')), '/');
            if ($settingSlug !== '' && SettingsVisibilityService::isSlugDisabled($settingSlug)) {
                abort(403, 'Esta opción ha sido desactivada por el administrador de la plataforma.');
            }
        }

        if (SettingsVisibilityService::isSlugDisabled('nav:roles') && $request->is('admin/shield/roles', 'admin/roles')) {
            return redirect(SettingsVisibilityService::getFirstEnabledSettingPath());
        }

        if (SettingsVisibilityService::isSlugDisabled('nav:companies') && $request->is('admin/companies', 'admin/companies/create')) {
            return redirect('/admin/my-company');
        }

        // Ir siempre por defecto al Panel del Punto de Venta al entrar a /admin o /admin/invoice
        if (
            $request->is('admin', 'admin/invoice')
            && $request->isMethod('GET')
            && class_exists(\Webkul\PointOfSale\Filament\Admin\Pages\Dashboard::class)
        ) {
            try {
                return redirect(\Webkul\PointOfSale\Filament\Admin\Pages\Dashboard::getUrl(panel: 'admin'));
            } catch (\Throwable) {
            }
        }

        $topNavChecks = [
            'nav:roles' => ['admin/shield/roles/*', 'admin/roles/*'],
            'nav:companies' => ['admin/companies*'],
            'nav:teams' => ['admin/teams*'],
            'nav:fields' => ['admin/fields*'],
            'nav:sequences' => ['admin/sequences*'],
        ];
        foreach ($topNavChecks as $key => $patterns) {
            if (SettingsVisibilityService::isSlugDisabled($key) && $request->is(...$patterns)) {
                abort(403, 'Esta opción ha sido desactivada por el administrador de la plataforma.');
            }
        }

        return $next($request);
    }

    public static function activateTenant(Tenant $tenant): void
    {
        app()->instance('currentTenant', $tenant);

        Config::set('database.connections.pgsql.database', $tenant->db_name);
        DB::purge('pgsql');
        DB::reconnect('pgsql');

        if (class_exists(\Webkul\PluginManager\Package::class)) {
            \Webkul\PluginManager\Package::$plugins = [];
        }

        $tenantPublicPath = storage_path("tenants/{$tenant->slug}/app/public");
        if (! is_dir($tenantPublicPath)) {
            @mkdir($tenantPublicPath, 0775, true);
        }
        Config::set('filesystems.disks.public.root', $tenantPublicPath);
        Storage::forgetDisk('public');

        // Usar el nombre real de la empresa en las pestañas del navegador (<title>) y marca
        $displayName = null;
        try {
            if (DB::getSchemaBuilder()->hasTable('companies')) {
                $displayName = DB::table('companies')->orderBy('id')->value('name');
            }
        } catch (\Throwable) {
        }
        $displayName = trim((string) ($displayName ?: $tenant->name));
        if ($displayName !== '') {
            Config::set('app.name', $displayName);
            try {
                Filament::getPanel('admin')?->brandName($displayName);
            } catch (\Throwable) {
            }
        }

        self::pruneUninstalledPluginComponents();
    }

    protected static function pruneUninstalledPluginComponents(): void
    {
        try {
            if (! DB::getSchemaBuilder()->hasTable('plugins')) {
                return;
            }

            $installed = DB::table('plugins')
                ->where('is_installed', true)
                ->pluck('name')
                ->all();

            $namespaceMap = [
                'crm' => 'Webkul\\Crm\\',
                'projects' => 'Webkul\\Project\\',
                'employees' => 'Webkul\\Employee\\',
                'sales' => 'Webkul\\Sale\\',
                'purchases' => 'Webkul\\Purchase\\',
                'inventories' => 'Webkul\\Inventory\\',
                'invoices' => 'Webkul\\Invoice\\',
                'payments' => 'Webkul\\Payment\\',
                'accounts' => 'Webkul\\Account\\',
                'contacts' => 'Webkul\\Partner\\',
                'products' => 'Webkul\\Product\\',
                'point-of-sale' => 'Webkul\\PointOfSale\\',
            ];

            $prefixes = [];
            foreach ($namespaceMap as $pluginName => $namespace) {
                if (! in_array($pluginName, $installed, true)) {
                    $prefixes[] = $namespace;
                }
            }

            if (empty($prefixes)) {
                return;
            }

            $panel = Filament::getPanel('admin');
            if (! $panel) {
                return;
            }

            $isUninstalled = static function (string $class) use ($prefixes): bool {
                foreach ($prefixes as $prefix) {
                    if (str_starts_with($class, $prefix)) {
                        return true;
                    }
                }

                return false;
            };

            Closure::bind(function () use ($isUninstalled): void {
                $this->resources = array_values(array_filter(
                    $this->resources,
                    fn (string $cls): bool => ! $isUninstalled($cls)
                ));
                $this->pages = array_values(array_filter(
                    $this->pages,
                    fn (string $cls): bool => ! $isUninstalled($cls)
                ));
                $this->widgets = array_values(array_filter(
                    $this->widgets,
                    fn (string $cls): bool => ! $isUninstalled($cls)
                ));
                $this->clusters = array_values(array_filter(
                    $this->clusters,
                    fn (string $cls): bool => ! $isUninstalled($cls)
                ));

                $filteredClustered = [];
                foreach ($this->clusteredComponents as $cluster => $components) {
                    if ($isUninstalled((string) $cluster)) {
                        continue;
                    }
                    $filteredClustered[$cluster] = array_values(array_filter(
                        $components,
                        fn (string $cls): bool => ! $isUninstalled($cls)
                    ));
                }
                $this->clusteredComponents = $filteredClustered;
            }, $panel, get_class($panel))();
        } catch (\Throwable) {
        }
    }

    public static function makeTenantCookie(string $slug, Request $request): Cookie
    {
        $signature = hash_hmac('sha256', $slug, (string) config('app.key'));
        $value = "{$slug}|{$signature}";
        $isHttps = $request->isSecure()
            || (strtolower((string) $request->header('X-Forwarded-Proto', '')) === 'https')
            || str_contains((string) $request->header('CF-Visitor', ''), 'https');

        return cookie(
            self::COOKIE_NAME,
            $value,
            60 * 24 * 365 * 5,
            '/',
            null,
            $isHttps,
            true,
            false,
            'Lax'
        );
    }

    public static function forgetTenantCookie(): Cookie
    {
        return cookie()->forget(self::COOKIE_NAME, '/');
    }

    public static function resolveSlugFromCookie(Request $request): ?string
    {
        $raw = $request->cookie(self::COOKIE_NAME) ?? ($_COOKIE[self::COOKIE_NAME] ?? null);
        if (! is_string($raw) || ! str_contains($raw, '|')) {
            return null;
        }

        [$slug, $sig] = explode('|', $raw, 2);
        $expected = hash_hmac('sha256', $slug, (string) config('app.key'));

        return hash_equals($expected, $sig) ? $slug : null;
    }
}
