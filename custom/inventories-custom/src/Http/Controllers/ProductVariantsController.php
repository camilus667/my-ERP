<?php

namespace Aureus\InventoriesCustom\Http\Controllers;

use Aureus\InventoriesCustom\Support\VariantOrderHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Webkul\Inventory\Enums\LocationType;
use Webkul\Product\Models\Product;
use Webkul\Support\Models\Company;

class ProductVariantsController extends Controller
{
    public function index(Product $product): JsonResponse
    {
        $orderedIds = VariantOrderHelper::orderedVariantIdsForParent((int) $product->id);

        if (empty($orderedIds)) {
            return response()->json(['data' => []]);
        }

        $variants = Product::query()
            ->whereIn('id', $orderedIds)
            ->with([
                'combinations.productAttributeValue.attribute',
                'combinations.productAttributeValue.attributeOption',
                'uom',
            ])
            ->get()
            ->keyBy('id');

        $stockByVariant = DB::table('inventories_product_quantities as pq')
            ->join('inventories_locations as loc', 'loc.id', '=', 'pq.location_id')
            ->whereIn('pq.product_id', $orderedIds)
            ->where('loc.type', LocationType::INTERNAL->value)
            ->where('loc.is_scrap', false)
            ->groupBy('pq.product_id')
            ->selectRaw('pq.product_id, SUM(pq.quantity) as total_qty')
            ->pluck('total_qty', 'pq.product_id');

        $currency = $product->company?->currency ?? Company::with('currency')->orderBy('id')->first()?->currency;
        $symbol = $currency?->symbol ?: ($currency?->name ?: '');

        $rows = [];
        foreach ($orderedIds as $variantId) {
            $variant = $variants->get($variantId);
            if (! $variant) {
                continue;
            }

            $comboParts = $variant->combinations
                ->sortBy(fn ($c): int => (int) ($c->productAttributeValue?->attribute?->sort ?? 0))
                ->map(function ($c): ?string {
                    $attrName = $c->productAttributeValue?->attribute?->name;
                    $optName = $c->productAttributeValue?->attributeOption?->name;
                    if (! $optName) {
                        return null;
                    }

                    return $attrName ? "{$attrName}: {$optName}" : $optName;
                })
                ->filter()
                ->values()
                ->all();

            $label = ! empty($comboParts) ? implode(' · ', $comboParts) : $variant->name;
            $qtyNum = (float) ($stockByVariant[$variantId] ?? 0);
            $qtyClean = fmod($qtyNum, 1.0) === 0.0
                ? (string) (int) $qtyNum
                : rtrim(rtrim(number_format($qtyNum, 4, '.', ''), '0'), '.');

            $priceNum = (float) ($variant->price ?? 0);
            $costNum = (float) ($variant->cost ?? 0);

            $rows[] = [
                'id'        => $variant->id,
                'label'     => $label,
                'reference' => $variant->reference ?: '—',
                'barcode'   => $variant->barcode ?: '—',
                'cost'      => number_format($costNum, 2, '.', ','),
                'cost_num'  => $costNum,
                'price'     => number_format($priceNum, 2, '.', ','),
                'price_num' => $priceNum,
                'stock'     => $qtyClean,
                'stock_num' => $qtyNum,
                'uom'       => $variant->uom?->name ?? '',
            ];
        }

        return response()->json([
            'parent_id'       => $product->id,
            'currency_symbol' => $symbol,
            'data'            => $rows,
        ]);
    }
}
