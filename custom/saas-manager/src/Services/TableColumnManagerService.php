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
                'label'  => 'Productos: Productos (Inventario · Facturas · POS)',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ListProductsWithQuickSetup',
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\BaseListProductsWithQuickSetup',
                    'Aureus\\PosModern\\Filament\\Overrides\\PosListProductsClean',
                    'Webkul\\Inventory\\Filament\\Clusters\\Products\\Resources\\ProductResource\\Pages\\ListProducts',
                    'Webkul\\Product\\Filament\\Resources\\ProductResource\\Pages\\ListProducts',
                    'Webkul\\Invoice\\Filament\\Clusters\\Customers\\Resources\\ProductResource\\Pages\\ListProducts',
                    'Webkul\\Invoice\\Filament\\Clusters\\Vendors\\Resources\\ProductResource\\Pages\\ListProducts',
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Products\\Resources\\ProductResource\\Pages\\ListProducts',
                ],
            ],
            'inventory:variants' => [
                'module' => 'Inventario',
                'label'  => 'Productos: Variantes (Inventario · Facturas · POS)',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ManageVariantsOrdered',
                    'Webkul\\Inventory\\Filament\\Clusters\\Products\\Resources\\ProductResource\\Pages\\ManageVariants',
                    'Webkul\\Product\\Filament\\Resources\\ProductResource\\Pages\\ManageVariants',
                    'Webkul\\Invoice\\Filament\\Clusters\\Customers\\Resources\\ProductResource\\Pages\\ManageVariants',
                    'Webkul\\Invoice\\Filament\\Clusters\\Vendors\\Resources\\ProductResource\\Pages\\ManageVariants',
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Products\\Resources\\ProductResource\\Pages\\ManageVariants',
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
                'label'  => 'Configuraciones: Categorías (Global)',
                'tables' => [
                    'Aureus\\InventoriesCustom\\Filament\\Overrides\\ListProductCategoriesWithColor',
                    'Webkul\\Inventory\\Filament\\Clusters\\Configurations\\Resources\\ProductCategoryResource\\Pages\\ListProductCategories',
                    'Webkul\\Product\\Filament\\Resources\\CategoryResource\\Pages\\ListCategories',
                    'Webkul\\Invoice\\Filament\\Clusters\\Configuration\\Resources\\ProductCategoryResource\\Pages\\ListProductCategories',
                ],
            ],
            'inventory:attributes' => [
                'module' => 'Inventario',
                'label'  => 'Configuraciones: Atributos (Global)',
                'tables' => [
                    'Webkul\\Inventory\\Filament\\Clusters\\Configurations\\Resources\\ProductAttributeResource\\Pages\\ListProductAttributes',
                    'Webkul\\Product\\Filament\\Resources\\AttributeResource\\Pages\\ListAttributes',
                    'Webkul\\Invoice\\Filament\\Clusters\\Configuration\\Resources\\ProductAttributeResource\\Pages\\ListProductAttributes',
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Configurations\\Resources\\AttributeResource\\Pages\\ListAttributes',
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
            'invoices:taxes' => [
                'module' => 'Facturas',
                'label'  => 'Configuraciones: Impuestos · Grupos',
                'tables' => [
                    'Webkul\\Invoice\\Filament\\Clusters\\Configuration\\Resources\\TaxResource\\Pages\\ListTaxes',
                    'Webkul\\Invoice\\Filament\\Clusters\\Configuration\\Resources\\TaxGroupResource\\Pages\\ListTaxGroups',
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Configurations\\Resources\\TaxResource\\Pages\\ListTaxes',
                ],
            ],
            'invoices:currencies' => [
                'module' => 'Facturas',
                'label'  => 'Configuraciones: Monedas',
                'tables' => [
                    'Webkul\\Invoice\\Filament\\Clusters\\Configuration\\Resources\\CurrencyResource\\Pages\\ListCurrencies',
                ],
            ],
            'invoices:payment_terms' => [
                'module' => 'Facturas',
                'label'  => 'Configuraciones: Términos de pago',
                'tables' => [
                    'Webkul\\Invoice\\Filament\\Clusters\\Configuration\\Resources\\PaymentTermResource\\Pages\\ListPaymentTerms',
                ],
            ],
            'invoices:bank_accounts' => [
                'module' => 'Facturas',
                'label'  => 'Configuraciones: Cuentas bancarias',
                'tables' => [
                    'Webkul\\Invoice\\Filament\\Clusters\\Configuration\\Resources\\BankAccountResource\\Pages\\ListBankAccounts',
                ],
            ],
            'pos:orders' => [
                'module' => 'Punto de venta',
                'label'  => 'Pedidos: Pedidos del POS',
                'tables' => [
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Orders\\Resources\\OrderResource\\Pages\\ListOrders',
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Orders\\Resources\\SessionResource\\Pages\\ManageOrders',
                ],
            ],
            'pos:sessions' => [
                'module' => 'Punto de venta',
                'label'  => 'Pedidos: Sesiones de caja',
                'tables' => [
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Orders\\Resources\\SessionResource\\Pages\\ListSessions',
                ],
            ],
            'pos:payments' => [
                'module' => 'Punto de venta',
                'label'  => 'Pedidos: Pagos del POS',
                'tables' => [
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Orders\\Resources\\PaymentResource\\Pages\\ListPayments',
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Orders\\Resources\\SessionResource\\Pages\\ManagePayments',
                ],
            ],
            'pos:payment_methods' => [
                'module' => 'Punto de venta',
                'label'  => 'Configuraciones: Métodos de pago',
                'tables' => [
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Configurations\\Resources\\PaymentMethodResource\\Pages\\ListPaymentMethods',
                ],
            ],
            'pos:configs' => [
                'module' => 'Punto de venta',
                'label'  => 'Configuraciones: Puntos de venta (Cajas)',
                'tables' => [
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Configurations\\Resources\\ConfigResource\\Pages\\ListConfigs',
                ],
            ],
            'pos:categories' => [
                'module' => 'Punto de venta',
                'label'  => 'Configuraciones: Categorías POS',
                'tables' => [
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Configurations\\Resources\\CategoryResource\\Pages\\ListCategories',
                ],
            ],
            'pos:printers' => [
                'module' => 'Punto de venta',
                'label'  => 'Configuraciones: Impresoras',
                'tables' => [
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Orders\\Resources\\PrinterResource\\Pages\\ListPrinters',
                ],
            ],
            'contacts:partners' => [
                'module' => 'Contacto',
                'label'  => 'Contactos: Listado (Global · Clientes · Proveedores)',
                'tables' => [
                    'Aureus\\ContactsCustom\\Filament\\Pages\\RetailListPartners',
                    'Aureus\\PosModern\\Filament\\Overrides\\PosListCustomersClean',
                    'Webkul\\Contact\\Filament\\Resources\\PartnerResource\\Pages\\ListPartners',
                    'Webkul\\Invoice\\Filament\\Clusters\\Customers\\Resources\\CustomerResource\\Pages\\ListCustomers',
                    'Webkul\\Invoice\\Filament\\Clusters\\Vendors\\Resources\\VendorResource\\Pages\\ListVendors',
                    'Webkul\\PointOfSale\\Filament\\Admin\\Clusters\\Orders\\Resources\\CustomerResource\\Pages\\ListCustomers',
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

    public static function normalizeColumnLabel(string $name, string $label, ?string $currencySymbol = null, ?string $tableKey = null): string
    {
        $trimmed = trim($label);
        $lower = mb_strtolower($trimmed);

        $isProductContext = $tableKey === null
            ? false
            : in_array(static::resolveCanonicalTableKey($tableKey), ['inventory:products', 'inventory:variants', 'inventory:quantities'], true);

        if ($name === 'images' || in_array($lower, ['imágenes', 'imagenes', 'imagen'], true)) {
            return 'Img';
        }
        if ($name === 'on_hand' || in_array($lower, ['disponible', 'cantidad disponible'], true)) {
            return 'Disp.';
        }
        if ($name === 'forecasted' || $lower === 'previsto') {
            return 'Prev.';
        }
        if ($name === 'code' || in_array($lower, ['código', 'codigo'], true) || ($name === 'reference' && $isProductContext)) {
            return 'Cod';
        }
        if ($name === 'reference' && ! $isProductContext) {
            return $trimmed !== '' ? $trimmed : 'Referencia';
        }
        if ($name === 'barcode' || in_array($lower, ['código de barras', 'codigo de barras', 'barcode', 'barras', 'cod. barras'], true)) {
            return 'Cod. Barras';
        }
        if ($name === 'combinations' || $lower === 'valores de variante') {
            return 'Variante';
        }
        if ($name === 'payment_state' || $lower === 'payment state') {
            return 'Estado de pago';
        }
        if ($name === 'role_badge' || $lower === 'role badge') {
            return 'Rol';
        }
        if ($name === 'cost' || in_array($lower, ['cost', 'costo unitario'], true)) {
            return $currencySymbol ? "Costo {$currencySymbol}" : 'Costo';
        }
        if ($name === 'price' || in_array($lower, ['price', 'precio de venta'], true)) {
            return $currencySymbol ? "Precio {$currencySymbol}" : 'Precio';
        }
        if ($name === 'total_costo') {
            return $currencySymbol ? "Total Costo {$currencySymbol}" : 'Total Costo';
        }
        if ($name === 'total_venta') {
            return $currencySymbol ? "Total Venta {$currencySymbol}" : 'Total Venta';
        }

        // Limpiar paréntesis de moneda cuando hay símbolo dinámico
        if ($currencySymbol) {
            $trimmed = str_replace(["({$currencySymbol})"], $currencySymbol, $trimmed);
        }

        return $trimmed !== '' ? $trimmed : $name;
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
