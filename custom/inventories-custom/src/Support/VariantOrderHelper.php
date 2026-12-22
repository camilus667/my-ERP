<?php

namespace Aureus\InventoriesCustom\Support;

use Aureus\PosModern\Models\PosModernAttributeSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VariantOrderHelper
{
    private const SIZE_RANK_MAP = [
        'XXXS' => 10, '3XS' => 10,
        'XXS'  => 20, '2XS' => 20,
        'XS'   => 30,
        'S'    => 40, 'SMALL' => 40, 'CH' => 40,
        'M'    => 50, 'MEDIUM' => 50, 'MEDIANA' => 50, 'MEDIANO' => 50,
        'L'    => 60, 'LARGE' => 60, 'GRANDE' => 60, 'G' => 60,
        'XL'   => 70, 'EXTRA LARGE' => 70, 'XG' => 70,
        'XXL'  => 80, '2XL' => 80, 'DOBLE XL' => 80, 'XXG' => 80,
        'XXXL' => 90, '3XL' => 90, 'TRIPLE XL' => 90,
        'XXXXL' => 100, '4XL' => 100,
        'XXXXXL' => 110, '5XL' => 110,
    ];

    public static function logicalOptionRank(?string $optName): ?float
    {
        $raw = mb_strtoupper(trim((string) $optName));
        if ($raw === '') {
            return null;
        }

        if (isset(self::SIZE_RANK_MAP[$raw])) {
            return (float) self::SIZE_RANK_MAP[$raw];
        }

        $tokens = preg_split('/[\s(\/,-]+/', $raw);
        $first = $tokens[0] ?? '';
        if ($first !== '' && isset(self::SIZE_RANK_MAP[$first])) {
            return (float) self::SIZE_RANK_MAP[$first];
        }

        if (preg_match('/^(?:TALLA\s*)?(\d+(?:\.\d+)?)(?:\s*\/\s*\d+)?$/', $raw, $m)) {
            return 1000.0 + (float) $m[1];
        }

        return null;
    }

    /**
     * @return array{0: int, 1: float}
     */
    public static function optionSortKey(?string $optName, int $optSort, bool $manualOrder): array
    {
        if ($manualOrder) {
            return [0, (float) $optSort];
        }

        $logical = self::logicalOptionRank($optName);
        if ($logical !== null) {
            return [0, $logical];
        }

        return [1, (float) $optSort];
    }

    public static function isManualOrder(int $attributeId): bool
    {
        if (! Schema::hasTable('pos_modern_attribute_settings')) {
            return false;
        }

        return (bool) PosModernAttributeSetting::query()
            ->where('attribute_id', $attributeId)
            ->value('manual_order');
    }

    /**
     * @return array<int, int>
     */
    public static function orderedVariantIdsForParent(int $parentId): array
    {
        $variants = DB::table('products_products as p')
            ->where('p.parent_id', $parentId)
            ->whereNull('p.deleted_at')
            ->pluck('p.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (empty($variants)) {
            return [];
        }

        $hasAttrSettings = Schema::hasTable('pos_modern_attribute_settings');

        $comboQuery = DB::table('products_product_combinations as pc')
            ->join('products_product_attribute_values as pav', 'pav.id', '=', 'pc.product_attribute_value_id')
            ->join('products_attributes as a', 'a.id', '=', 'pav.attribute_id')
            ->join('products_attribute_options as o', 'o.id', '=', 'pav.attribute_option_id')
            ->whereIn('pc.product_id', $variants);

        if ($hasAttrSettings) {
            $comboQuery->leftJoin('pos_modern_attribute_settings as pmas', 'pmas.attribute_id', '=', 'a.id');
        }

        $combos = $comboQuery
            ->select([
                'pc.product_id',
                'a.sort as attr_sort',
                'o.name as opt_name',
                'o.sort as opt_sort',
                $hasAttrSettings
                    ? DB::raw('COALESCE(pmas.manual_order, false) as manual_order')
                    : DB::raw('false as manual_order'),
            ])
            ->orderBy('a.sort')
            ->get()
            ->groupBy('product_id');

        usort($variants, function (int $aId, int $bId) use ($combos): int {
            $aList = $combos->get($aId, collect());
            $bList = $combos->get($bId, collect());
            $len = max($aList->count(), $bList->count());

            for ($i = 0; $i < $len; $i++) {
                $aItem = $aList->get($i);
                $bItem = $bList->get($i);

                [$ag, $av] = $aItem
                    ? self::optionSortKey($aItem->opt_name, (int) $aItem->opt_sort, (bool) $aItem->manual_order)
                    : [1, 0.0];
                [$bg, $bv] = $bItem
                    ? self::optionSortKey($bItem->opt_name, (int) $bItem->opt_sort, (bool) $bItem->manual_order)
                    : [1, 0.0];

                if ($ag !== $bg) {
                    return $ag <=> $bg;
                }
                if ($av !== $bv) {
                    return $av <=> $bv;
                }
            }

            return $aId <=> $bId;
        });

        return $variants;
    }

    public static function applyVariantOrderToQuery(Builder $query, int $parentId, string $productIdColumn = 'product_id'): Builder
    {
        $orderedIds = self::orderedVariantIdsForParent($parentId);

        if (empty($orderedIds)) {
            return $query;
        }

        $cases = [];
        foreach ($orderedIds as $index => $variantId) {
            $cases[] = "WHEN {$variantId} THEN {$index}";
        }

        $caseSql = 'CASE '.$productIdColumn.' '.implode(' ', $cases).' ELSE 999999 END';

        return $query->orderByRaw($caseSql);
    }

    public static function sortAttributeOptions(Collection $options, int $attributeId): Collection
    {
        $manual = self::isManualOrder($attributeId);

        return $options
            ->sort(function ($a, $b) use ($manual): int {
                [$ag, $av] = self::optionSortKey($a->name ?? null, (int) ($a->sort ?? 0), $manual);
                [$bg, $bv] = self::optionSortKey($b->name ?? null, (int) ($b->sort ?? 0), $manual);

                if ($ag !== $bg) {
                    return $ag <=> $bg;
                }
                if ($av !== $bv) {
                    return $av <=> $bv;
                }

                return ((int) ($a->id ?? 0)) <=> ((int) ($b->id ?? 0));
            })
            ->values();
    }

    public static function syncVariantNamesForParent(object $parent): int
    {
        if (! $parent || empty($parent->id) || empty($parent->name)) {
            return 0;
        }

        $variants = DB::table('products_products')
            ->where('parent_id', $parent->id)
            ->whereNull('deleted_at')
            ->get(['id', 'name', 'reference', 'images']);

        if ($variants->isEmpty()) {
            return 0;
        }

        $parentRef = trim((string) ($parent->reference ?? ''));
        $rawParentImages = $parent->images ?? null;
        if (is_string($rawParentImages)) {
            $decoded = json_decode($rawParentImages, true);
            $parentImages = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawParentImages)) {
            $parentImages = $rawParentImages;
        } else {
            $parentImages = [];
        }
        $parentImagesJson = ! empty($parentImages) ? json_encode(array_values($parentImages)) : null;

        $combosByVariant = DB::table('products_product_combinations as pc')
            ->join('products_product_attribute_values as pav', 'pav.id', '=', 'pc.product_attribute_value_id')
            ->join('products_attributes as a', 'a.id', '=', 'pav.attribute_id')
            ->join('products_attribute_options as o', 'o.id', '=', 'pav.attribute_option_id')
            ->whereIn('pc.product_id', $variants->pluck('id')->all())
            ->orderBy('a.sort')
            ->orderBy('pc.id')
            ->select(['pc.product_id', 'o.name as opt_name'])
            ->get()
            ->groupBy('product_id');

        $updated = 0;
        foreach ($variants as $variant) {
            $optNames = $combosByVariant->get($variant->id, collect())
                ->pluck('opt_name')
                ->filter()
                ->values()
                ->all();

            $updates = [];

            if (! empty($optNames)) {
                $expectedName = $parent->name.' - '.implode(' / ', $optNames);
                if ($variant->name !== $expectedName) {
                    $updates['name'] = $expectedName;
                }

                if ($parentRef !== '') {
                    $suffixParts = array_map(function (string $opt): string {
                        $clean = preg_replace('/\s*\(.*?\)\s*/', '', $opt) ?? $opt;
                        $clean = preg_replace('/[^A-Za-z0-9]+/', '', $clean) ?? $clean;

                        return trim($clean);
                    }, $optNames);
                    $suffix = implode('-', array_filter($suffixParts));
                    if ($suffix !== '') {
                        $expectedRef = $parentRef.'-'.$suffix;
                        if ($variant->reference !== $expectedRef) {
                            $updates['reference'] = $expectedRef;
                        }
                    }
                }
            }

            if ($parentImagesJson !== null && $variant->images !== $parentImagesJson) {
                $updates['images'] = $parentImagesJson;
            }

            if (! empty($updates)) {
                DB::table('products_products')
                    ->where('id', $variant->id)
                    ->update($updates);
                $updated++;
            }
        }

        return $updated;
    }
}
