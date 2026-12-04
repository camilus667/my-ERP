<?php

namespace Aureus\SaasManager\Services;

use Illuminate\Support\Facades\DB;

class DefaultRolesService
{
    public static function getRoleDefinitions(): array
    {
        return [
            'Administrador' => [
                'description' => 'Acceso completo al negocio (ventas, POS, inventario, compras, usuarios y reportes).',
                'include_all' => true,
                'exclude_patterns' => ['custom_field', 'field_', '_field', 'sequence', 'team', 'role'],
            ],
            'Cajero / Vendedor' => [
                'description' => 'Punto de venta (POS), cobros, órdenes de venta y consulta de clientes y productos.',
                'include_patterns' => [
                    'pos', 'point_of_sale', 'sale', 'order', 'partner', 'customer',
                    'view_product', 'view_any_product', 'view_category', 'view_any_category',
                    'payment', 'invoice', 'receipt',
                ],
                'exclude_patterns' => ['delete', 'force_delete', 'restore', 'setting', 'manage_', 'cost', 'company', 'user', 'role'],
            ],
            'Encargado de Inventario' => [
                'description' => 'Gestión de productos, stock, almacenes, recepciones, entregas y ajustes.',
                'include_patterns' => [
                    'product', 'inventory', 'warehouse', 'location', 'operation', 'transfer',
                    'stock', 'category', 'uom', 'packaging', 'attribute', 'brand', 'lot',
                ],
                'exclude_patterns' => ['delete', 'force_delete', 'account', 'invoice', 'payment', 'user', 'role', 'setting'],
            ],
            'Compras y Facturación' => [
                'description' => 'Proveedores, órdenes de compra, facturas, pagos y reportes financieros básicos.',
                'include_patterns' => [
                    'purchase', 'vendor', 'supplier', 'partner', 'bill', 'invoice',
                    'payment', 'account', 'tax', 'journal', 'view_product', 'view_any_product',
                ],
                'exclude_patterns' => ['force_delete', 'user', 'role', 'custom_field', 'sequence'],
            ],
        ];
    }

    public static function syncRolesOnConnection(string $connectionName = 'tenant'): int
    {
        $conn = DB::connection($connectionName);
        $schema = $conn->getSchemaBuilder();

        if (! $schema->hasTable('roles') || ! $schema->hasTable('permissions') || ! $schema->hasTable('role_has_permissions')) {
            return 0;
        }

        $permissions = $conn->table('permissions')
            ->where('guard_name', 'web')
            ->get(['id', 'name']);

        $now = now();
        $synced = 0;

        foreach (self::getRoleDefinitions() as $roleName => $rules) {
            $role = $conn->table('roles')
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if ($role) {
                $roleId = $role->id;
                $conn->table('roles')->where('id', $roleId)->update(['updated_at' => $now]);
            } else {
                $roleId = $conn->table('roles')->insertGetId([
                    'name' => $roleName,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $matchedIds = [];
            foreach ($permissions as $perm) {
                $name = strtolower((string) $perm->name);

                $excluded = false;
                foreach ($rules['exclude_patterns'] ?? [] as $ex) {
                    if (str_contains($name, $ex)) {
                        $excluded = true;
                        break;
                    }
                }
                if ($excluded) {
                    continue;
                }

                if (! empty($rules['include_all'])) {
                    $matchedIds[] = $perm->id;
                    continue;
                }

                foreach ($rules['include_patterns'] ?? [] as $inc) {
                    if (str_contains($name, $inc)) {
                        $matchedIds[] = $perm->id;
                        break;
                    }
                }
            }

            $conn->table('role_has_permissions')->where('role_id', $roleId)->delete();
            if (! empty($matchedIds)) {
                $rows = array_map(fn ($pid): array => [
                    'permission_id' => $pid,
                    'role_id' => $roleId,
                ], array_unique($matchedIds));
                $conn->table('role_has_permissions')->insert($rows);
            }

            $synced++;
        }

        return $synced;
    }
}
