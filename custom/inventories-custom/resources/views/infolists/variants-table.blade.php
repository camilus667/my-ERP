@php
    $record = $getRecord();
    $orderedIds = $record ? \Aureus\InventoriesCustom\Support\VariantOrderHelper::orderedVariantIdsForParent((int) $record->id) : [];

    $rows = [];
    $symbol = '';

    if (! empty($orderedIds)) {
        $currency = $record->company?->currency ?? \Webkul\Support\Models\Company::with('currency')->orderBy('id')->first()?->currency;
        $symbol = $currency?->symbol ?: ($currency?->name ?: '');

        $variants = \Webkul\Product\Models\Product::query()
            ->whereIn('id', $orderedIds)
            ->with([
                'combinations.productAttributeValue.attribute',
                'combinations.productAttributeValue.attributeOption',
                'uom',
            ])
            ->get()
            ->keyBy('id');

        $stockByVariant = \Illuminate\Support\Facades\DB::table('inventories_product_quantities as pq')
            ->join('inventories_locations as loc', 'loc.id', '=', 'pq.location_id')
            ->whereIn('pq.product_id', $orderedIds)
            ->where('loc.type', \Webkul\Inventory\Enums\LocationType::INTERNAL->value)
            ->where('loc.is_scrap', false)
            ->groupBy('pq.product_id')
            ->selectRaw('pq.product_id, SUM(pq.quantity) as total_qty')
            ->pluck('total_qty', 'pq.product_id');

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

            $qtyNum = (float) ($stockByVariant[$variantId] ?? 0);
            $qtyClean = fmod($qtyNum, 1.0) === 0.0
                ? (string) (int) $qtyNum
                : rtrim(rtrim(number_format($qtyNum, 4, '.', ''), '0'), '.');

            $rows[] = [
                'label'     => ! empty($comboParts) ? implode(' · ', $comboParts) : $variant->name,
                'reference' => $variant->reference ?: '—',
                'barcode'   => $variant->barcode ?: '—',
                'cost'      => number_format((float) ($variant->cost ?? 0), 2, '.', ','),
                'price'     => number_format((float) ($variant->price ?? 0), 2, '.', ','),
                'stock'     => $qtyClean,
                'stock_num' => $qtyNum,
                'uom'       => $variant->uom?->name ?? '',
            ];
        }
    }
@endphp

@once
    <style>
        .pv-wrap {
            width: 100%;
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid rgba(15, 23, 42, 0.1);
        }
        .dark .pv-wrap {
            border-color: rgba(255, 255, 255, 0.09);
        }
        .pv-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            min-width: 480px;
        }
        .pv-table thead tr {
            background: rgba(15, 23, 42, 0.04);
            border-bottom: 1px solid rgba(15, 23, 42, 0.08);
        }
        .dark .pv-table thead tr {
            background: rgba(255, 255, 255, 0.04);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .pv-table th {
            padding: 7px 10px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            text-align: left;
            white-space: nowrap;
        }
        .dark .pv-table th {
            color: #94a3b8;
        }
        .pv-table th.is-center,
        .pv-table td.is-center {
            text-align: center;
            font-variant-numeric: tabular-nums;
        }
        .pv-table tbody tr {
            border-top: 1px solid rgba(15, 23, 42, 0.06);
        }
        .dark .pv-table tbody tr {
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }
        .pv-table tbody tr:hover {
            background: rgba(15, 23, 42, 0.025);
        }
        .dark .pv-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }
        .pv-table td {
            padding: 0.29rem 6px;
            font-size: 0.84rem;
            color: #1e293b;
            white-space: nowrap;
            vertical-align: middle;
        }
        .dark .pv-table td {
            color: #e2e8f0;
        }
        .pv-table td.is-label {
            font-weight: 500;
            padding-left: 12px;
        }
        .pv-table td.is-code {
            color: #64748b;
        }
        .dark .pv-table td.is-code {
            color: #94a3b8;
        }
        .pv-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.75rem;
            padding: 0.1rem 0.45rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.15rem;
            font-variant-numeric: tabular-nums;
        }
        .pv-badge.is-ok {
            color: #059669;
            background: rgba(16, 185, 129, 0.12);
        }
        .dark .pv-badge.is-ok {
            color: #4ade80;
            background: rgba(34, 197, 94, 0.15);
        }
        .pv-badge.is-low {
            color: #d97706;
            background: rgba(245, 158, 11, 0.14);
        }
        .dark .pv-badge.is-low {
            color: #fbbf24;
            background: rgba(245, 158, 11, 0.16);
        }
        .pv-badge.is-zero {
            color: #dc2626;
            background: rgba(239, 68, 68, 0.12);
        }
        .dark .pv-badge.is-zero {
            color: #f87171;
            background: rgba(239, 68, 68, 0.16);
        }
    </style>
@endonce

@if (! empty($rows))
    <div class="pv-wrap">
        <table class="pv-table">
            <thead>
                <tr>
                    <th>Variante</th>
                    <th class="is-center" title="Código">Cod</th>
                    <th class="is-center" title="Código de barras">Cod. Barras</th>
                    <th class="is-center">{{ $symbol ? "Costo {$symbol}" : 'Costo' }}</th>
                    <th class="is-center">{{ $symbol ? "Precio {$symbol}" : 'Precio' }}</th>
                    <th class="is-center" title="Disponible">Disp.</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $r)
                    <tr>
                        <td class="is-label">{{ $r['label'] }}</td>
                        <td class="is-code is-center">{{ $r['reference'] }}</td>
                        <td class="is-code is-center">{{ $r['barcode'] }}</td>
                        <td class="is-center">{{ $r['cost'] }}</td>
                        <td class="is-center">{{ $r['price'] }}</td>
                        <td class="is-center">
                            @php
                                $badgeClass = $r['stock_num'] <= 0 ? 'is-zero' : ($r['stock_num'] <= 5 ? 'is-low' : 'is-ok');
                            @endphp
                            <span class="pv-badge {{ $badgeClass }}">{{ $r['stock'] }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
