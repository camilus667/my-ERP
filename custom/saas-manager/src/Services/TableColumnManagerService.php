<?php

namespace Aureus\SaasManager\Services;

use Aureus\SaasManager\Models\TableColumnDefault;
use Aureus\SaasManager\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TableColumnManagerService
{
    protected static bool $tableVerified = false;

    public static function ensureTableExists(): void
    {
        if (static::$tableVerified) {
            return;
        }

        if (! Schema::connection('central')->hasTable('saas_table_column_defaults')) {
            Schema::connection('central')->create('saas_table_column_defaults', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->string('table_key');
                $table->string('table_label')->nullable();
                $table->json('columns_state');
                $table->boolean('was_reordered')->default(false);
                $table->timestamps();

                $table->unique(['tenant_id', 'table_key']);
            });
        }

        static::$tableVerified = true;
    }

    public static function getCatalog(): array
    {
        return [
            'inventory:operations' => [
                'module' => 'Inventario',
                'label'  => 'Operaciones: Recepciones',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ListReceiptsClean',
                    'Webkul\\Inventory\\Filament\\Clusters\\Operations\\Resources\\ReceiptResource\\Pages\\ListReceipts',
                    'Webkul\\Inventory\\Filament\\Clusters\\Operations\\Resources\\DeliveryResource\\Pages\\ListDeliveries',
                    'Webkul\\Inventory\\Filament\\Clusters\\Operations\\Resources\\InternalResource\\Pages\\ListInternals',
                ],
            ],
            'inventory:scraps' => [
                'module' => 'Inventario',
                'label'  => 'Operaciones: Mermas',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ListScrapsClean',
                    'Webkul\\Inventory\\Filament\\Clusters\\Operations\\Resources\\ScrapResource\\Pages\\ListScraps',
                ],
            ],
            'inventory:products' => [
                'module' => 'Inventario',
                'label'  => 'Productos: Productos (todas las pestañas)',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ListProductsWithQuickSetup',
                    'Webkul\\Inventory\\Filament\\Clusters\\Products\\Resources\\ProductResource\\Pages\\ListProducts',
                ],
            ],
            'inventory:variants' => [
                'module' => 'Inventario',
                'label'  => 'Productos: Variantes',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ManageVariantsOrdered',
                    'Webkul\\Inventory\\Filament\\Clusters\\Products\\Resources\\ProductResource\\Pages\\ManageVariants',
                ],
            ],
            'inventory:quantities' => [
                'module' => 'Inventario',
                'label'  => 'Informes: Stock actual',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ReportingManageQuantitiesClean',
                    'Webkul\\Inventory\\Filament\\Clusters\\Operations\\Resources\\QuantityResource\\Pages\\ManageQuantities',
                    'Webkul\\Inventory\\Filament\\Clusters\\Reporting\\Resources\\QuantityResource\\Pages\\ManageQuantities',
                ],
            ],
            'inventory:moves' => [
                'module' => 'Inventario',
                'label'  => 'Informes: Movimientos',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ReportingManageMovesClean',
                    'Webkul\\Inventory\\Filament\\Clusters\\Reporting\\Resources\\MoveResource\\Pages\\ManageMoves',
                ],
            ],
            'inventory:categories' => [
                'module' => 'Inventario',
                'label'  => 'Configuraciones: Categorías',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ListProductCategoriesWithColor',
                    'Webkul\\Inventory\\Filament\\Clusters\\Configurations\\Resources\\ProductCategoryResource\\Pages\\ListProductCategories',
                ],
            ],
            'inventory:warehouses' => [
                'module' => 'Inventario',
                'label'  => 'Configuraciones: Almacenes',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ListWarehousesClean',
                    'Webkul\\Inventory\\Filament\\Clusters\\Configurations\\Resources\\WarehouseResource\\Pages\\ListWarehouses',
                ],
            ],
            'invoices:customer_invoices' => [
                'module' => 'Facturas',
                'label'  => 'Clientes: Facturas · Notas de crédito',
                'tables' => [
                    'Webkul\\Invoice\\Filament\\Clusters\\Customers\\Resources\\InvoiceResource\\Pages\\ListInvoices',
                    'Webkul\\Invoice\\Filament\\Clusters\\Customers\\Resources\\CreditNoteResource\\Pages\\ListCreditNotes',
                ],
            ],
            'invoices:vendor_bills' => [
                'module' => 'Facturas',
                'label'  => 'Proveedores: Facturas de proveedor · Reembolsos',
                'tables' => [
                    'Webkul\\Invoice\\Filament\\Clusters\\Vendors\\Resources\\BillResource\\Pages\\ListBills',
                    'Webkul\\Invoice\\Filament\\Clusters\\Vendors\\Resources\\RefundResource\\Pages\\ListRefunds',
                ],
            ],
            'invoices:payments' => [
                'module' => 'Facturas',
                'label'  => 'Clientes / Proveedores: Pagos',
                'tables' => [
                    'Webkul\\Invoice\\Filament\\Clusters\\Customers\\Resources\\PaymentResource\\Pages\\ListPayments',
                    'Webkul\\Invoice\\Filament\\Clusters\\Vendors\\Resources\\PaymentResource\\Pages\\ListPayments',
                ],
            ],
            'pos:orders' => [
                'module' => 'Punto de venta',
                'label'  => 'Pedidos: Pedidos del POS',
                'tables' => [
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Orders\\Resources\\OrderResource\\Pages\\ListOrders',
                ],
            ],
            'pos:sessions' => [
                'module' => 'Punto de venta',
                'label'  => 'Pedidos: Sesiones de caja',
                'tables' => [
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Orders\\Resources\\SessionResource\\Pages\\ListSessions',
                ],
            ],
            'pos:products' => [
                'module' => 'Punto de venta',
                'label'  => 'Productos: Productos del POS',
                'tables' => [
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Products\\Resources\\ProductResource\\Pages\\ListProducts',
                ],
            ],
            'contacts:partners' => [
                'module' => 'Contacto',
                'label'  => 'Contactos: Listado',
                'tables' => [
                    'Aureus\\ContactsCustom\\Filament\\Pages\\RetailListPartners',
                    'Webkul\\Contact\\Filament\\Resources\\PartnerResource\\Pages\\ListPartners',
                ],
            ],
        ];
    }

    public static function extractColumnsFromPage(string $pageClass): array
    {
        if (! class_exists($pageClass) || ! method_exists($pageClass, 'getResource')) {
            return [];
        }

        try {
            $page = app($pageClass);
            $table = \Filament\Tables\Table::make($page);

            // Preferir el método table() propio del override si existe (refleja columnas reales modificadas)
            if (method_exists($page, 'table')) {
                $table = $page->table($table);
            } else {
                $resource = $pageClass::getResource();
                if (! class_exists($resource) || ! method_exists($resource, 'table')) {
                    return [];
                }
                $table = $resource::table($table);
            }

            $columns = [];
            static::collectLeafColumns($table->getColumns(), $columns);

            if (! empty($columns)) {
                return $columns;
            }
        } catch (\Throwable) {
        }

        // Respaldo al Resource base si el override requiere contexto de Livewire montado
        try {
            $page = app($pageClass);
            $resource = $pageClass::getResource();
            if (! class_exists($resource) || ! method_exists($resource, 'table')) {
                return [];
            }
            $table = $resource::table(\Filament\Tables\Table::make($page));
            $columns = [];
            static::collectLeafColumns($table->getColumns(), $columns);

            return $columns;
        } catch (\Throwable) {
            return [];
        }
    }

    protected static function collectLeafColumns(array $items, array &$result): void
    {
        foreach ($items as $item) {
            if ($item instanceof \Filament\Tables\Columns\Column) {
                $name = $item->getName();
                $label = $item->getLabel();

                $result[] = [
                    'name'      => $name,
                    'label'     => filled($label) ? (string) $label : $name,
                    'isToggled' => ! $item->isToggledHiddenByDefault(),
                ];
            } elseif (method_exists($item, 'getComponents')) {
                static::collectLeafColumns($item->getComponents(), $result);
            }
        }
    }

    public static function resolveCanonicalTableKey(string $tableKey): string
    {
        foreach (static::getCatalog() as $groupKey => $meta) {
            if ($tableKey === $groupKey || in_array($tableKey, $meta['tables'], true)) {
                return $groupKey;
            }
        }

        return $tableKey;
    }

    public static function resolveTableLabel(string $tableKey, ?string $fallback = null): string
    {
        $canonical = static::resolveCanonicalTableKey($tableKey);
        $catalog = static::getCatalog();

        if (isset($catalog[$canonical])) {
            return $catalog[$canonical]['label'];
        }

        return $fallback ?: class_basename($tableKey);
    }

    public static function resolveModuleForKey(string $tableKey): string
    {
        $canonical = static::resolveCanonicalTableKey($tableKey);
        $catalog = static::getCatalog();

        if (isset($catalog[$canonical])) {
            return $catalog[$canonical]['module'];
        }

        return match (true) {
            str_contains($tableKey, 'Inventory')    => 'Inventario',
            str_contains($tableKey, 'Invoice')      => 'Facturas',
            str_contains($tableKey, 'PointOfSale')  => 'Punto de venta',
            str_contains($tableKey, 'Contact'),
            str_contains($tableKey, 'Partner')      => 'Contacto',
            default                                 => 'Otros',
        };
    }

    public static function resolveCurrentTenantId(): ?int
    {
        if (app()->bound('currentTenant')) {
            return app('currentTenant')->id;
        }

        return Tenant::whereIn('slug', ['empresa-base', 'principal'])->value('id');
    }

    public static function isBaseCompany(?int $tenantId): bool
    {
        if ($tenantId === null) {
            return true;
        }

        $centralDb = config('database.connections.central.database');

        return Tenant::where('id', $tenantId)
            ->where(fn ($q) => $q->whereIn('slug', ['principal', 'empresa-base'])->orWhere('db_name', $centralDb))
            ->exists();
    }

    public static function getEffectiveConfig(string $tableKey, ?int $tenantId): ?TableColumnDefault
    {
        static::ensureTableExists();

        if ($tenantId !== null) {
            $tenantConfig = TableColumnDefault::where('tenant_id', $tenantId)
                ->where('table_key', $tableKey)
                ->first();

            if ($tenantConfig) {
                return $tenantConfig;
            }
        }

        return TableColumnDefault::whereNull('tenant_id')
            ->where('table_key', $tableKey)
            ->first();
    }

    public static function getGlobalDefault(string $tableKey): ?TableColumnDefault
    {
        static::ensureTableExists();

        return TableColumnDefault::whereNull('tenant_id')
            ->where('table_key', $tableKey)
            ->first();
    }

    public static function saveForTenant(
        string $tableKey,
        ?int $tenantId,
        array $columnsState,
        bool $wasReordered,
        ?string $tableLabel = null
    ): TableColumnDefault {
        static::ensureTableExists();

        $attributes = [
            'table_label' => $tableLabel ?: class_basename($tableKey),
            'columns_state' => $columnsState,
            'was_reordered' => $wasReordered,
        ];

        $existing = TableColumnDefault::where('table_key', $tableKey)
            ->when($tenantId === null, fn ($q) => $q->whereNull('tenant_id'), fn ($q) => $q->where('tenant_id', $tenantId))
            ->first();

        if ($existing) {
            $existing->update($attributes);

            return $existing;
        }

        return TableColumnDefault::create(array_merge($attributes, [
            'tenant_id' => $tenantId,
            'table_key' => $tableKey,
        ]));
    }

    public static function resetForTenant(string $tableKey, ?int $tenantId): ?TableColumnDefault
    {
        static::ensureTableExists();

        if ($tenantId !== null) {
            TableColumnDefault::where('tenant_id', $tenantId)
                ->where('table_key', $tableKey)
                ->delete();
        }

        return static::getGlobalDefault($tableKey);
    }

    public static function mergeWithDefault(array $savedState, array $defaultState): array
    {
        $defaultByName = collect($defaultState)->keyBy('name');
        $merged = [];
        $seen = [];

        foreach ($savedState as $item) {
            $name = $item['name'] ?? null;
            if (! $name || ! $defaultByName->has($name)) {
                continue;
            }

            $fresh = $defaultByName->get($name);
            $isHidden = (bool) ($item['isHidden'] ?? false);
            $fresh['isHidden'] = $isHidden;
            $fresh['isToggled'] = $isHidden ? false : (bool) ($item['isToggled'] ?? $fresh['isToggled']);
            $merged[] = $fresh;
            $seen[$name] = true;
        }

        foreach ($defaultState as $item) {
            $name = $item['name'] ?? null;
            if ($name && ! isset($seen[$name])) {
                $merged[] = $item;
            }
        }

        return $merged;
    }
}
