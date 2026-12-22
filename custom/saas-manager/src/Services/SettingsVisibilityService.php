<?php

namespace Aureus\SaasManager\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingsVisibilityService
{
    public const TABLE = 'saas_settings_profiles';

    protected static array $cachedDisabledByTenant = [];

    public static function getCatalog(): array
    {
        return [
            'manage-tasks' => [
                'label' => 'Gestionar tareas',
                'group' => 'Proyectos',
                'tier' => 'non_retail',
            ],
            'manage-time' => [
                'label' => 'Gestionar tiempo',
                'group' => 'Proyectos',
                'tier' => 'non_retail',
            ],
            'manage-activity' => [
                'label' => 'Gestionar actividades',
                'group' => 'Proyectos',
                'tier' => 'non_retail',
            ],
            'manage-currency' => [
                'label' => 'Gestionar moneda',
                'group' => 'General',
                'tier' => 'essential',
            ],
            'manage-users' => [
                'label' => 'Gestionar usuarios',
                'group' => 'General',
                'tier' => 'essential',
            ],
            'manage-branding' => [
                'label' => 'Personalización de marca',
                'group' => 'General',
                'tier' => 'essential',
            ],
            'email/manage-outgoing-mail' => [
                'label' => 'Correo saliente',
                'group' => 'Correo y SMS',
                'tier' => 'optional_size',
            ],
            'mail-servers' => [
                'label' => 'Correo entrante',
                'group' => 'Correo y SMS',
                'tier' => 'non_retail',
            ],
            'inbound-emails' => [
                'label' => 'Correos recibidos',
                'group' => 'Correo y SMS',
                'tier' => 'non_retail',
            ],
            'sms/manage-sms' => [
                'label' => 'Pasarela SMS',
                'group' => 'Correo y SMS',
                'tier' => 'non_retail',
            ],
            'crm/manage-crm' => [
                'label' => 'Gestionar CRM',
                'group' => 'CRM y Leads',
                'tier' => 'non_retail',
            ],
            'crm/manage-lead-scoring' => [
                'label' => 'Puntuación de leads',
                'group' => 'CRM y Leads',
                'tier' => 'non_retail',
            ],
            'crm/manage-lead-generation' => [
                'label' => 'Generación de leads',
                'group' => 'CRM y Leads',
                'tier' => 'non_retail',
            ],
            'inventory/manage-operations' => [
                'label' => 'Operaciones (Inv.)',
                'group' => 'Inventario',
                'tier' => 'essential',
            ],
            'inventory/manage-products' => [
                'label' => 'Productos (Inv.)',
                'group' => 'Inventario',
                'tier' => 'non_retail',
            ],
            'inventory/manage-warehouses' => [
                'label' => 'Almacenes',
                'group' => 'Inventario',
                'tier' => 'optional_size',
            ],
            'inventory/manage-traceability' => [
                'label' => 'Trazabilidad',
                'group' => 'Inventario',
                'tier' => 'non_retail',
            ],
            'inventory/manage-logistics' => [
                'label' => 'Logística avanzada',
                'group' => 'Inventario',
                'tier' => 'non_retail',
            ],
            'products' => [
                'label' => 'Manage Products',
                'group' => 'Compras y Ventas',
                'tier' => 'non_retail',
            ],
            'purchase/manage-orders' => [
                'label' => 'Pedidos (Compras)',
                'group' => 'Compras y Ventas',
                'tier' => 'optional_size',
            ],
            'purchase/manage-products' => [
                'label' => 'Productos (Compras)',
                'group' => 'Compras y Ventas',
                'tier' => 'non_retail',
            ],
            'sale/manage-products' => [
                'label' => 'Productos (Ventas)',
                'group' => 'Compras y Ventas',
                'tier' => 'non_retail',
            ],
            'sale/manage-invoicing' => [
                'label' => 'Facturación (Ventas)',
                'group' => 'Compras y Ventas',
                'tier' => 'optional_size',
            ],
            'sale/manage-pricing' => [
                'label' => 'Precios (Ventas)',
                'group' => 'Compras y Ventas',
                'tier' => 'essential',
            ],
            'sale/manage-quotation-and-order' => [
                'label' => 'Presupuesto y pedido',
                'group' => 'Compras y Ventas',
                'tier' => 'optional_size',
            ],
            'point-of-sale/manage-accounts' => [
                'label' => 'Contabilidad (POS)',
                'group' => 'Punto de Venta',
                'tier' => 'essential',
            ],
            'point-of-sale/manage-inventory' => [
                'label' => 'Inventario (POS)',
                'group' => 'Punto de Venta',
                'tier' => 'essential',
            ],
            'point-of-sale/manage-products' => [
                'label' => 'Productos (POS)',
                'group' => 'Punto de Venta',
                'tier' => 'essential',
            ],
            'nav:roles' => [
                'label' => 'Roles (Barra superior)',
                'group' => 'Barra de Configuración',
                'tier' => 'optional_size',
            ],
            'nav:teams' => [
                'label' => 'Equipos (Barra superior)',
                'group' => 'Barra de Configuración',
                'tier' => 'optional_size',
            ],
            'nav:companies' => [
                'label' => 'Empresas (Barra superior)',
                'group' => 'Barra de Configuración',
                'tier' => 'non_retail',
            ],
            'nav:fields' => [
                'label' => 'Campos personalizados',
                'group' => 'Barra de Configuración',
                'tier' => 'non_retail',
            ],
            'nav:sequences' => [
                'label'  => 'Secuencias',
                'group'  => 'Barra de Configuración',
                'tier'   => 'non_retail',
            ],

            // --- Simplificaciones Retail por Módulo ---
            'retail:dashboard:hide-home' => [
                'label'  => 'Ocultar enlace "Dashboard / Inicio" (/admin) del menú superior (priorizar Panel POS)',
                'group'  => 'Simplificación de Panel de Control',
                'module' => 'dashboard',
                'tier'   => 'retail_ui',
            ],
            'retail:dashboard:hide-invoice-nav' => [
                'label'  => 'Ocultar enlace rápido de Facturación (/admin/invoice) del menú superior',
                'group'  => 'Simplificación de Panel de Control',
                'module' => 'dashboard',
                'tier'   => 'retail_ui',
            ],
            'retail:dashboard:hide-project-nav' => [
                'label'  => 'Ocultar módulo Proyectos (/admin/project) del menú superior',
                'group'  => 'Simplificación de Panel de Control',
                'module' => 'dashboard',
                'tier'   => 'retail_ui',
            ],

            'retail:contacts:tabs' => [
                'label'  => 'Pestañas simplificadas (Todos | Clientes | Proveedores | Archivados)',
                'group'  => 'Simplificación de Contactos',
                'module' => 'contacts',
                'tier'   => 'retail_ui',
            ],
            'retail:contacts:cards' => [
                'label'  => 'Tarjetas compactas 4x4 con badge Cliente/Proveedor y menú ⋮ arriba (sin Programar actividad)',
                'group'  => 'Simplificación de Contactos',
                'module' => 'contacts',
                'tier'   => 'retail_ui',
            ],
            'retail:contacts:hide-columns-btn' => [
                'label'  => 'Ocultar botón de columnas en listado de Contactos',
                'group'  => 'Simplificación de Contactos',
                'module' => 'contacts',
                'tier'   => 'retail_ui',
            ],
            'retail:contacts:alpha-sort' => [
                'label'  => 'Orden alfabético por defecto (A–Z) y botón Ordenar en Contactos',
                'group'  => 'Simplificación de Contactos',
                'module' => 'contacts',
                'tier'   => 'retail_ui',
            ],
            'retail:contacts:form' => [
                'label'  => 'Formulario 3×3 (Rol Cliente por defecto; sin Avatar, Particular/Empresa, Etiquetas ni pestañas)',
                'group'  => 'Simplificación de Contactos',
                'module' => 'contacts',
                'tier'   => 'retail_ui',
            ],
            'retail:contacts:hide-config' => [
                'label'  => 'Ocultar Configuraciones (Titles, Sectores, Bancos, Etiquetas) y Cuentas bancarias',
                'group'  => 'Simplificación de Contactos',
                'module' => 'contacts',
                'tier'   => 'retail_ui',
            ],

            'retail:inventory:operations' => [
                'label'  => 'Operaciones: dejar solo 5 (ocultar Dropshipping, Todas y Reabastecimiento)',
                'group'  => 'Simplificación de Inventario',
                'module' => 'inventory',
                'tier'   => 'retail_ui',
            ],
            'retail:inventory:products' => [
                'label'  => 'Productos: mantener Productos y Números de Serie (ocultar Paquetes y BOM)',
                'group'  => 'Simplificación de Inventario',
                'module' => 'inventory',
                'tier'   => 'retail_ui',
            ],
            'retail:inventory:configs' => [
                'label'  => 'Configuraciones: dejar Categorías, Atributos y UOM (ocultar 9 de logística industrial)',
                'group'  => 'Simplificación de Inventario',
                'module' => 'inventory',
                'tier'   => 'retail_ui',
            ],
            'retail:inventory:hide-settings' => [
                'label'  => 'Ocultar Configuración técnica del menú superior de Inventario',
                'group'  => 'Simplificación de Inventario',
                'module' => 'inventory',
                'tier'   => 'retail_ui',
            ],

            'retail:company:compact' => [
                'label'  => 'Diseño compacto en 2 tarjetas en PC y responsivo en móvil (sin Guardar duplicado)',
                'group'  => 'Simplificación de Mi Empresa',
                'module' => 'company',
                'tier'   => 'retail_ui',
            ],
            'retail:company:labels' => [
                'label'  => 'Ocultar Calle 2 y renombrar Dirección, Moneda, Fundación, Ciudad, Logotipo (220px)',
                'group'  => 'Simplificación de Mi Empresa',
                'module' => 'company',
                'tier'   => 'retail_ui',
            ],
            'retail:company:hide-icon' => [
                'label'  => 'Ocultar ícono de edificio junto a "Mi Empresa" en el menú superior',
                'group'  => 'Simplificación de Mi Empresa',
                'module' => 'company',
                'tier'   => 'retail_ui',
            ],
            'retail:company:hide-user-invitation' => [
                'label'  => 'Ocultar opción "Habilitar invitación de usuarios" en Configuración',
                'group'  => 'Simplificación de Mi Empresa',
                'module' => 'company',
                'tier'   => 'retail_ui',
            ],
        ];
    }

    public static function getPresets(): array
    {
        return [
            'retail_basic' => [
                'label' => 'Retail Básico (Tienda única / POS)',
                'description' => 'Solo lo esencial para tienda y POS. Oculta proyectos, CRM, correo/SMS, logística avanzada y opciones de multi-sucursal.',
            ],
            'retail_standard' => [
                'label' => 'Retail Estándar (PyME)',
                'description' => 'Incluye almacenes, compras, facturación y presupuestos; oculta proyectos, CRM/leads, correo entrante, SMS y logística avanzada.',
            ],
            'full' => [
                'label' => 'Completo (Empresa / Todas)',
                'description' => 'Todas las 28 opciones habilitadas.',
            ],
        ];
    }

    public static function getPresetDisabledSlugs(string $presetKey): array
    {
        if ($presetKey === 'full') {
            return array_keys(array_filter(
                self::getCatalog(),
                fn (array $item): bool => $item['tier'] === 'retail_ui'
            ));
        }

        if ($presetKey === 'retail_standard') {
            return array_keys(array_filter(
                self::getCatalog(),
                fn (array $item): bool => $item['tier'] === 'non_retail'
            ));
        }

        if ($presetKey === 'retail_basic') {
            return array_keys(array_filter(
                self::getCatalog(),
                fn (array $item): bool => in_array($item['tier'], ['non_retail', 'optional_size'], true)
            ));
        }

        return [];
    }

    public static function ensureTableExists(): void
    {
        try {
            $schema = Schema::connection('central');
            if (! $schema->hasTable(self::TABLE)) {
                $schema->create(self::TABLE, function (Blueprint $table): void {
                    $table->id();
                    $table->unsignedBigInteger('tenant_id')->nullable()->unique();
                    $table->string('preset_key', 50)->nullable();
                    $table->json('disabled_slugs');
                    $table->timestamps();
                });
            }
        } catch (\Throwable) {
        }
    }

    public static function resolveCurrentTenantId(): ?int
    {
        return app()->bound('currentTenant') ? app('currentTenant')->id : null;
    }

    public static function hasCustomOverride(?int $tenantId): bool
    {
        if ($tenantId === null) {
            return false;
        }

        try {
            self::ensureTableExists();

            return DB::connection('central')
                ->table(self::TABLE)
                ->where('tenant_id', $tenantId)
                ->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public static function getProfile(?int $tenantId = null): array
    {
        self::ensureTableExists();
        $conn = DB::connection('central');

        if ($tenantId !== null) {
            $row = $conn->table(self::TABLE)->where('tenant_id', $tenantId)->first();
            if ($row) {
                return [
                    'is_override' => true,
                    'preset_key' => $row->preset_key ?? 'custom',
                    'disabled_slugs' => json_decode((string) $row->disabled_slugs, true) ?: [],
                ];
            }
        }

        $global = $conn->table(self::TABLE)->whereNull('tenant_id')->first();
        if ($global) {
            return [
                'is_override' => false,
                'preset_key' => $global->preset_key ?? 'custom',
                'disabled_slugs' => json_decode((string) $global->disabled_slugs, true) ?: [],
            ];
        }

        return [
            'is_override' => false,
            'preset_key' => 'full',
            'disabled_slugs' => [],
        ];
    }

    public static function getDisabledSlugs(?int $tenantId = null): array
    {
        $tenantId ??= self::resolveCurrentTenantId();
        $cacheKey = $tenantId === null ? 'global' : (string) $tenantId;

        if (isset(self::$cachedDisabledByTenant[$cacheKey])) {
            return self::$cachedDisabledByTenant[$cacheKey];
        }

        try {
            $profile = self::getProfile($tenantId);
            $slugs = array_map(fn ($s) => trim((string) $s, '/'), $profile['disabled_slugs']);

            return self::$cachedDisabledByTenant[$cacheKey] = $slugs;
        } catch (\Throwable) {
            return self::$cachedDisabledByTenant[$cacheKey] = [];
        }
    }

    public static function saveProfile(?int $tenantId, array $disabledSlugs, ?string $presetKey = null): void
    {
        self::ensureTableExists();

        $catalogKeys = array_keys(self::getCatalog());
        $clean = array_values(array_unique(array_intersect(
            array_map(fn ($s) => trim((string) $s, '/'), $disabledSlugs),
            $catalogKeys
        )));

        $conn = DB::connection('central');
        $now = now();

        $query = $tenantId === null
            ? $conn->table(self::TABLE)->whereNull('tenant_id')
            : $conn->table(self::TABLE)->where('tenant_id', $tenantId);

        if ($query->exists()) {
            $query->update([
                'preset_key' => $presetKey ?? 'custom',
                'disabled_slugs' => json_encode($clean),
                'updated_at' => $now,
            ]);
        } else {
            $conn->table(self::TABLE)->insert([
                'tenant_id' => $tenantId,
                'preset_key' => $presetKey ?? 'custom',
                'disabled_slugs' => json_encode($clean),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Si se guarda la Base Global (tenant_id = null), eliminar cualquier override previo de empresa-base
        // para que Empresa Base siempre refleje automáticamente la Base Global.
        if ($tenantId === null && class_exists(\Aureus\SaasManager\Models\Tenant::class)) {
            $baseIds = \Aureus\SaasManager\Models\Tenant::query()
                ->where('slug', 'empresa-base')
                ->pluck('id')
                ->all();

            if (! empty($baseIds)) {
                $conn->table(self::TABLE)->whereIn('tenant_id', $baseIds)->delete();
            }
        }

        self::$cachedDisabledByTenant = [];
    }

    public static function resetTenantOverride(int $tenantId): void
    {
        self::ensureTableExists();
        DB::connection('central')->table(self::TABLE)->where('tenant_id', $tenantId)->delete();
        self::$cachedDisabledByTenant = [];
    }

    public static function isSlugDisabled(string $slug, ?int $tenantId = null): bool
    {
        $slug = trim($slug, '/');

        return in_array($slug, self::getDisabledSlugs($tenantId), true);
    }

    public static function isRetailEnabled(string $slug, ?int $tenantId = null): bool
    {
        return ! self::isSlugDisabled($slug, $tenantId);
    }

    public static function getFirstEnabledSettingPath(?int $tenantId = null): string
    {
        $disabled = self::getDisabledSlugs($tenantId);
        foreach (array_keys(self::getCatalog()) as $slug) {
            if (! in_array($slug, $disabled, true)) {
                return '/admin/settings/' . $slug;
            }
        }

        return '/admin/settings/manage-currency';
    }
}
