<?php

namespace Aureus\SaasManager\Services;

use Illuminate\Support\Facades\DB;

class ChartOfAccountsTranslator
{
    /**
     * Mapa de códigos del plan contable base -> nombres claros en español.
     */
    public static function getTranslations(): array
    {
        return [
            '101000' => 'Activos Corrientes',
            '110100' => 'Valorización de Inventario',
            '110200' => 'Mercadería por Recibir (Transitoria)',
            '110300' => 'Mercadería Entregada (Salida de Stock)',
            '110400' => 'Costo de Producción',
            '110500' => 'Trabajo en Proceso',
            '121000' => 'Cuentas por Cobrar (Clientes)',
            '121100' => 'Productos por Recibir',
            '128000' => 'Gastos Pagados por Anticipado',
            '131000' => 'Impuestos Pagados',
            '132000' => 'Impuestos por Cobrar / Crédito Fiscal',
            '141000' => 'Anticipos',
            '151000' => 'Activos Fijos',
            '191000' => 'Activos No Corrientes',
            '201000' => 'Pasivos Corrientes',
            '211000' => 'Cuentas por Pagar (Proveedores)',
            '211100' => 'Facturas por Recibir',
            '212000' => 'Ingresos Diferidos',
            '230000' => 'Sueldos por Pagar',
            '230100' => 'Impuestos de Nómina (Empleado)',
            '230200' => 'Impuestos de Nómina (Empleador)',
            '251000' => 'Impuestos Cobrados / Débito Fiscal',
            '252000' => 'Impuestos por Pagar',
            '291000' => 'Pasivos No Corrientes',
            '301000' => 'Capital Social',
            '302000' => 'Dividendos',
            '400000' => 'Ventas de Productos',
            '441000' => 'Ganancia por Diferencia de Cambio',
            '442000' => 'Sobrante de Caja',
            '443000' => 'Faltante / Descuento de Caja',
            '450000' => 'Otros Ingresos',
            '500000' => 'Costo de Ventas',
            '600000' => 'Gastos Generales',
            '611000' => 'Compra de Equipos',
            '612000' => 'Alquiler / Renta',
            '620000' => 'Comisiones Bancarias',
            '630000' => 'Gastos de Sueldos',
            '641000' => 'Pérdida por Diferencia de Cambio',
            '642000' => 'Pérdida por Diferencia de Caja',
            '643000' => 'Ganancia por Descuento en Caja',
            '961000' => 'Gastos de I+D',
            '962000' => 'Gastos de Ventas',
            '101300' => 'Cuentas por Cobrar (POS)',
            '201100' => 'Tarjeta de Crédito',
            '101401' => 'Banco',
            '101501' => 'Caja (Efectivo)',
            '101402' => 'Cuenta Bancaria Transitoria',
            '101701' => 'Transferencia de Liquidez',
            '101403' => 'Cobros Pendientes de Conciliar',
            '101404' => 'Pagos Pendientes de Conciliar',
            '999999' => 'Resultados No Distribuidos',
        ];
    }

    public static function translateConnection(string $connectionName = 'tenant'): int
    {
        $conn = DB::connection($connectionName);

        if (! $conn->getSchemaBuilder()->hasTable('accounts_accounts')) {
            return 0;
        }

        $updated = 0;
        $now = now();

        foreach (self::getTranslations() as $code => $spanishName) {
            $count = $conn->table('accounts_accounts')
                ->where('code', $code)
                ->update([
                    'name' => $spanishName,
                    'updated_at' => $now,
                ]);
            $updated += $count;
        }

        return $updated;
    }
}
