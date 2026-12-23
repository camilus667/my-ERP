<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Illuminate\Support\Facades\DB;
use Webkul\Inventory\Enums\LocationType;
use Webkul\Inventory\Enums\MoveState;
use Webkul\Inventory\Enums\OperationType;
use Webkul\Inventory\Filament\Pages\Overview;
use Webkul\Inventory\Models\MoveLine;
use Webkul\Inventory\Models\Product;
use Webkul\Security\Settings\CurrencySettings;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Currency;
use Webkul\Support\Services\CompanyContext;

class OverviewClean extends Overview
{
    protected string $view = 'inventories-custom::pages.overview-clean';

    public function getTitle(): string
    {
        return 'Resumen';
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }

    protected function getViewData(): array
    {
        $currencySymbol = $this->resolveCurrencySymbol();

        // Stock interno real por producto/variante (evita contrapartidas negativas de inventario doble partida)
        $stockMap = DB::table('inventories_product_quantities as pq')
            ->join('inventories_locations as loc', 'loc.id', '=', 'pq.location_id')
            ->where('loc.type', LocationType::INTERNAL->value)
            ->where('loc.is_scrap', false)
            ->selectRaw('pq.product_id, SUM(pq.quantity) as total_qty')
            ->groupBy('pq.product_id')
            ->pluck('total_qty', 'pq.product_id')
            ->map(fn ($v): float => (float) $v)
            ->all();

        $parents = Product::query()
            ->whereNull('parent_id')
            ->with(['variants'])
            ->get(['id', 'name', 'reference', 'type', 'cost', 'price']);

        $totalProducts = $parents->count();
        $totalUnits = 0.0;
        $totalCost = 0.0;
        $totalSale = 0.0;
        $lowStockItems = [];

        foreach ($parents as $product) {
            $typeValue = is_object($product->type) && isset($product->type->value)
                ? (string) $product->type->value
                : (string) ($product->type ?? '');
            $isService = $typeValue === 'service' || strtoupper((string) ($product->reference ?? '')) === 'DISCOUNT';

            if ($product->variants->isNotEmpty()) {
                $qty = 0.0;
                $costVal = 0.0;
                $saleVal = 0.0;
                foreach ($product->variants as $variant) {
                    $vQty = (float) ($stockMap[$variant->id] ?? 0);
                    $qty += $vQty;
                    $costVal += $vQty * (float) ($variant->cost ?? 0);
                    $saleVal += $vQty * (float) ($variant->price ?? 0);
                }
            } else {
                $qty = (float) ($stockMap[$product->id] ?? 0);
                $costVal = $qty * (float) ($product->cost ?? 0);
                $saleVal = $qty * (float) ($product->price ?? 0);
            }

            $totalUnits += $qty;
            $totalCost += $costVal;
            $totalSale += $saleVal;

            if (! $isService && $qty <= 5) {
                $lowStockItems[] = [
                    'id'        => $product->id,
                    'name'      => $product->name,
                    'reference' => $product->reference ?: '—',
                    'qty'       => $qty,
                    'qty_clean' => $this->formatCleanQty($qty),
                    'url'       => url("/admin/inventory/products/products/{$product->id}/edit"),
                ];
            }
        }

        usort($lowStockItems, fn (array $a, array $b): int => $a['qty'] <=> $b['qty'] ?: strcmp($a['name'], $b['name']));
        $alertCount = count($lowStockItems);
        $lowStockTop = array_slice($lowStockItems, 0, 6);

        $recentMoves = MoveLine::query()
            ->with(['product', 'sourceLocation', 'destinationLocation', 'operation.operationType'])
            ->where('state', MoveState::DONE)
            ->orderByDesc('scheduled_at')
            ->limit(6)
            ->get()
            ->map(function ($move): array {
                $src = $move->sourceLocation?->type;
                $dst = $move->destinationLocation?->type;
                $opType = $move->operation?->operationType?->type;

                if ($opType === OperationType::INCOMING || ($dst === LocationType::INTERNAL && $src !== LocationType::INTERNAL)) {
                    $type = 'Entrada';
                    $sign = '+';
                    $tone = 'ok';
                } elseif ($opType === OperationType::OUTGOING || ($src === LocationType::INTERNAL && $dst !== LocationType::INTERNAL)) {
                    $type = 'Salida';
                    $sign = '-';
                    $tone = 'zero';
                } else {
                    $type = 'Ajuste';
                    $sign = '';
                    $tone = 'neutral';
                }

                return [
                    'date'    => $move->scheduled_at?->format('d/m H:i') ?? '—',
                    'product' => $move->product?->name ?? '—',
                    'type'    => $type,
                    'tone'    => $tone,
                    'qty'     => $sign.$this->formatCleanQty($move->uom_qty),
                ];
            })
            ->all();

        return [
            'currencySymbol' => $currencySymbol,
            'totalProducts'  => $totalProducts,
            'totalUnits'     => $this->formatCleanQty($totalUnits),
            'totalCost'      => number_format($totalCost, 2, '.', ','),
            'totalSale'      => number_format($totalSale, 2, '.', ','),
            'alertCount'     => $alertCount,
            'lowStockTop'    => $lowStockTop,
            'recentMoves'    => $recentMoves,
            'links'          => [
                [
                    'label' => 'Productos',
                    'desc'  => 'Catálogo, variantes y Carga Rápida',
                    'url'   => url('/admin/inventory/products/products'),
                    'icon'  => 'heroicon-o-cube',
                ],
                [
                    'label' => 'Stock actual',
                    'desc'  => 'Disponible, costos y valorización',
                    'url'   => url('/admin/inventory/reporting/quantities'),
                    'icon'  => 'heroicon-o-scale',
                ],
                [
                    'label' => 'Movimientos',
                    'desc'  => 'Entradas, salidas y ventas POS',
                    'url'   => url('/admin/inventory/reporting/moves'),
                    'icon'  => 'heroicon-o-arrows-right-left',
                ],
            ],
        ];
    }

    private function formatCleanQty($value): string
    {
        $num = (float) ($value ?? 0);

        return rtrim(rtrim(number_format($num, 4, '.', ''), '0'), '.') ?: '0';
    }

    private function resolveCurrencySymbol(): string
    {
        $currency = null;
        if (class_exists(CurrencySettings::class) && class_exists(Currency::class)) {
            try {
                $defaultCurrencyId = app(CurrencySettings::class)->default_currency_id;
                if ($defaultCurrencyId) {
                    $currency = Currency::where('id', $defaultCurrencyId)->first(['name', 'symbol']);
                }
            } catch (\Throwable) {
            }
        }
        if (! $currency && class_exists(CompanyContext::class)) {
            $currency = app(CompanyContext::class)->currentCompany()?->currency;
        }
        if (! $currency && class_exists(Company::class)) {
            $currency = Company::with('currency')->orderBy('id')->first()?->currency;
        }

        return $currency?->symbol ?: ($currency?->name ?: config('app.currency', 'S/'));
    }
}
