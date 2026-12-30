<?php

namespace Aureus\InventoriesCustom\Filament\Actions;

use Aureus\InventoriesCustom\Support\VariantOrderHelper;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Webkul\Inventory\Enums\LocationType;
use Webkul\Inventory\Models\Location;
use Webkul\Inventory\Models\ProductQuantity;
use Webkul\Inventory\Models\Warehouse;
use Webkul\Inventory\Settings\WarehouseSettings;
use Webkul\Product\Enums\ProductType;
use Webkul\Product\Exceptions\ProductInUseException;
use Webkul\Product\Exceptions\VariantInUseException;
use Webkul\Product\Models\Attribute;
use Webkul\Product\Models\AttributeOption;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductAttribute;
use Webkul\Product\Models\ProductAttributeValue;
use Webkul\Product\Support\VariantUsage;
use Webkul\Support\Filament\Forms\Components\Repeater;
use Webkul\Support\Filament\Forms\Components\Repeater\TableColumn;

class QuickProductSetupAction
{
    public static function make(?callable $productResolver = null): Action
    {
        $resolve = function (?Product $record = null) use ($productResolver): Product {
            $resolved = $record ?? ($productResolver ? $productResolver() : null);
            if (! $resolved instanceof Product) {
                return new Product(['name' => 'Producto']);
            }

            return $resolved->parent ?? $resolved;
        };

        return Action::make('quickProductSetup')
            ->label('Carga Rápida')
            ->icon('heroicon-o-bolt')
            ->color('primary')
            ->extraAttributes(['class' => 'fi-quick-setup-btn'])
            ->modalHeading(fn (?Product $record = null): string => 'Carga Rápida — '.($resolve($record)->name ?? 'Producto'))
            ->modalSubmitActionLabel('Guardar')
            ->modalWidth(Width::FourExtraLarge)
            ->schema(function (?Product $record = null) use ($resolve): array {
                $product = $resolve($record);
                $defaultLocationId = self::defaultStockLocationId($product);
                $locationsEnabled = (bool) settings(WarehouseSettings::class)->enable_locations;

                VariantOrderHelper::syncVariantNamesForParent($product);

                $productAttrs = $product->attributes()
                    ->with(['attribute', 'values'])
                    ->get()
                    ->sortBy(fn ($pa): int => (int) ($pa->attribute?->sort ?? $pa->sort ?? 0))
                    ->values();

                $attachedAttrIds = $productAttrs->pluck('attribute_id')->map(fn ($id): int => (int) $id)->all();

                $attrSelects = $productAttrs->map(function (ProductAttribute $pa) use ($product): Select {
                    $attrId = (int) $pa->attribute_id;
                    $attrName = $pa->attribute?->name ?? "Atributo #{$attrId}";
                    $selectedOptIds = $pa->values
                        ->pluck('attribute_option_id')
                        ->map(fn ($id): int => (int) $id)
                        ->values()
                        ->all();

                    return Select::make("attr_options.{$attrId}")
                        ->label($attrName)
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->default($selectedOptIds)
                        ->options(function () use ($attrId): array {
                            $options = AttributeOption::query()
                                ->where('attribute_id', $attrId)
                                ->get();

                            return VariantOrderHelper::sortAttributeOptions($options, $attrId)
                                ->pluck('name', 'id')
                                ->all();
                        })
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::rebuildLiveVariantRows($product, $get, $set));
                })->all();

                $extraAttrOptions = Attribute::query()
                    ->when(! empty($attachedAttrIds), fn ($q) => $q->whereNotIn('id', $attachedAttrIds))
                    ->orderBy('sort')
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all();

                $section1Schema = [];
                if (! empty($attrSelects)) {
                    $section1Schema[] = Grid::make(['default' => 1, 'md' => min(count($attrSelects), 2)])
                        ->schema($attrSelects);
                }

                if (! empty($extraAttrOptions)) {
                    $section1Schema[] = Grid::make(['default' => 1, 'md' => 12])
                        ->schema([
                            Select::make('extra_attribute_id')
                                ->label(empty($attrSelects) ? 'Atributo' : 'Agregar otro atributo')
                                ->options($extraAttrOptions)
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, Get $get, Set $set) use ($product): void {
                                    $set('extra_option_ids', []);
                                    self::rebuildLiveVariantRows($product, $get, $set);
                                })
                                ->columnSpan(['default' => 1, 'md' => 4]),
                            Select::make('extra_option_ids')
                                ->label('Opciones / Tallas')
                                ->multiple()
                                ->searchable()
                                ->preload()
                                ->options(function (Get $get): array {
                                    $attributeId = (int) $get('extra_attribute_id');
                                    if (! $attributeId) {
                                        return [];
                                    }
                                    $options = AttributeOption::query()
                                        ->where('attribute_id', $attributeId)
                                        ->get();

                                    return VariantOrderHelper::sortAttributeOptions($options, $attributeId)
                                        ->pluck('name', 'id')
                                        ->all();
                                })
                                ->live()
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::rebuildLiveVariantRows($product, $get, $set))
                                ->columnSpan(['default' => 1, 'md' => 8]),
                        ]);
                }

                $defaultRows = self::buildInitialRows($product, $defaultLocationId);

                return [
                    Section::make('1. Atributos y variantes')
                        ->compact()
                        ->schema($section1Schema),

                    Section::make('2. Costos, precios y stock por variante')
                        ->compact()
                        ->schema([
                            Select::make('location_id')
                                ->label('Ubicación')
                                ->options(fn () => Location::query()
                                    ->where('type', LocationType::INTERNAL)
                                    ->where('is_scrap', false)
                                    ->orderBy('full_name')
                                    ->pluck('full_name', 'id'))
                                ->default($defaultLocationId)
                                ->searchable()
                                ->preload()
                                ->required($locationsEnabled)
                                ->visible($locationsEnabled)
                                ->live()
                                ->afterStateUpdated(function ($state, Get $get, Set $set) use ($product): void {
                                    $byId = self::loadQuantitiesByLocation($product, $state ? (int) $state : null);
                                    $rows = $get('variant_rows') ?? [];
                                    foreach ($rows as $idx => $row) {
                                        $id = (int) ($row['id'] ?? 0);
                                        if ($id) {
                                            $rows[$idx]['qty'] = $byId[$id] ?? 0;
                                        }
                                    }
                                    $set('variant_rows', $rows);
                                }),
                            Repeater::make('variant_rows')
                                ->hiddenLabel()
                                ->compact()
                                ->addable(false)
                                ->deletable(false)
                                ->reorderable(false)
                                ->default($defaultRows)
                                ->table([
                                    TableColumn::make('label')->label('Variante'),
                                    TableColumn::make('cost')->label('Costo '.self::resolveCurrencySymbol($product))->width('115px'),
                                    TableColumn::make('price')->label('Precio '.self::resolveCurrencySymbol($product))->width('115px'),
                                    TableColumn::make('qty')->label('Stock'.(($uom = $product->uom?->name) && mb_strtolower($uom) !== 'unidades' ? " ({$uom})" : ''))->width('115px'),
                                ])
                                ->schema([
                                    Hidden::make('id'),
                                    Hidden::make('combo_key'),
                                    TextInput::make('label')
                                        ->disabled()
                                        ->dehydrated(false),
                                    TextInput::make('cost')
                                        ->numeric()
                                        ->minValue(0)
                                        ->step('any'),
                                    TextInput::make('price')
                                        ->numeric()
                                        ->minValue(0)
                                        ->step('any'),
                                    TextInput::make('qty')
                                        ->numeric()
                                        ->minValue(0)
                                        ->step('any'),
                                ]),
                        ]),
                ];
            })
            ->action(function (array $data, ?Product $record = null) use ($resolve): void {
                $product = $resolve($record);
                $locationId = ! empty($data['location_id'])
                    ? (int) $data['location_id']
                    : self::defaultStockLocationId($product);

                $desiredByAttr = self::extractDesiredOptionsMap($data);

                // Validate removals before mutating DB
                $removedValueIds = [];
                foreach ($product->attributes()->with('values')->get() as $pa) {
                    $attrId = (int) $pa->attribute_id;
                    $keptOptIds = $desiredByAttr[$attrId] ?? [];
                    foreach ($pa->values as $val) {
                        if (! in_array((int) $val->attribute_option_id, $keptOptIds, true)) {
                            $removedValueIds[] = (int) $val->id;
                        }
                    }
                }

                if (! empty($removedValueIds) && VariantUsage::valuesHaveVariantsInUse($removedValueIds)) {
                    VariantInUseException::make('values')->notify();

                    return;
                }

                $beforeVariantIds = $product->variants()->pluck('id')->map(fn ($id): int => (int) $id)->all();

                try {
                    if (! empty($desiredByAttr) || ! empty($removedValueIds)) {
                        DB::transaction(function () use ($product, $desiredByAttr): void {
                            foreach ($product->attributes()->with('values')->get() as $pa) {
                                $attrId = (int) $pa->attribute_id;
                                if (! isset($desiredByAttr[$attrId]) || empty($desiredByAttr[$attrId])) {
                                    $pa->values()->delete();
                                    $pa->delete();
                                }
                            }

                            foreach ($desiredByAttr as $attrId => $optionIds) {
                                if (empty($optionIds)) {
                                    continue;
                                }

                                $productAttr = ProductAttribute::query()->firstOrCreate(
                                    [
                                        'product_id'   => $product->id,
                                        'attribute_id' => $attrId,
                                    ],
                                    [
                                        'sort'       => (int) ($product->attributes()->max('sort') ?? 0) + 1,
                                        'creator_id' => Auth::id(),
                                    ]
                                );

                                $productAttr->values()
                                    ->whereNotIn('attribute_option_id', $optionIds)
                                    ->delete();

                                $existingOptIds = $productAttr->values()
                                    ->pluck('attribute_option_id')
                                    ->map(fn ($id): int => (int) $id)
                                    ->all();

                                $toAdd = array_diff($optionIds, $existingOptIds);
                                if (! empty($toAdd)) {
                                    $options = AttributeOption::query()->whereIn('id', $toAdd)->get()->keyBy('id');
                                    foreach ($toAdd as $optId) {
                                        $opt = $options->get($optId);
                                        if (! $opt) {
                                            continue;
                                        }
                                        ProductAttributeValue::create([
                                            'product_id'           => $product->id,
                                            'attribute_id'         => $attrId,
                                            'product_attribute_id' => $productAttr->id,
                                            'attribute_option_id'  => $optId,
                                            'extra_price'          => $opt->extra_price ?? 0,
                                        ]);
                                    }
                                }
                            }
                        });

                        $product->refresh();
                        if ($product->attributes()->exists()) {
                            $product->generateVariants();
                        }
                        $product->refresh();
                        VariantOrderHelper::syncVariantNamesForParent($product);
                    }
                } catch (ProductInUseException $e) {
                    $e->notify();

                    return;
                }

                $afterVariants = $product->variants()
                    ->with('combinations.productAttributeValue')
                    ->get();

                $variantByComboKey = [];
                foreach ($afterVariants as $v) {
                    $optIds = $v->combinations
                        ->map(fn ($c): int => (int) ($c->productAttributeValue?->attribute_option_id ?? 0))
                        ->filter()
                        ->sort()
                        ->values()
                        ->all();
                    if (! empty($optIds)) {
                        $variantByComboKey[implode('-', $optIds)] = $v;
                    }
                }

                $afterIds = $afterVariants->pluck('id')->map(fn ($id): int => (int) $id)->all();
                $createdCount = count(array_diff($afterIds, $beforeVariantIds));
                $removedCount = count(array_diff($beforeVariantIds, $afterIds));

                $costsUpdated = 0;
                $pricesUpdated = 0;
                $stockUpdated = 0;

                foreach ($data['variant_rows'] ?? [] as $row) {
                    $comboKey = (string) ($row['combo_key'] ?? '');
                    $targetModel = ($comboKey !== '' && isset($variantByComboKey[$comboKey]))
                        ? $variantByComboKey[$comboKey]
                        : Product::query()->find((int) ($row['id'] ?? 0));

                    if (! $targetModel) {
                        continue;
                    }

                    $modelUpdates = [];
                    if (isset($row['cost']) && $row['cost'] !== '') {
                        $newCost = (float) $row['cost'];
                        if ((float) $targetModel->cost !== $newCost) {
                            $modelUpdates['cost'] = $newCost;
                            $costsUpdated++;
                        }
                    }

                    if (isset($row['price']) && $row['price'] !== '') {
                        $newPrice = (float) $row['price'];
                        if ((float) $targetModel->price !== $newPrice) {
                            $modelUpdates['price'] = $newPrice;
                            $pricesUpdated++;
                        }
                    }

                    if (! empty($modelUpdates)) {
                        $targetModel->update($modelUpdates);
                    }

                    if ($locationId && isset($row['qty']) && $row['qty'] !== '') {
                        $qty = (float) $row['qty'];
                        if ($qty > 0 && ! $targetModel->is_storable && $targetModel->type === ProductType::GOODS) {
                            $targetModel->update(['is_storable' => true]);
                        }
                        if (self::upsertQuantity((int) $targetModel->id, $locationId, $product->company_id, $qty)) {
                            $stockUpdated++;
                        }
                    }
                }

                $parts = [];
                if ($createdCount > 0) {
                    $parts[] = "{$createdCount} variante(s) creada(s)";
                }
                if ($removedCount > 0) {
                    $parts[] = "{$removedCount} variante(s) eliminada(s)";
                }
                if ($costsUpdated > 0) {
                    $parts[] = "{$costsUpdated} costo(s) actualizado(s)";
                }
                if ($pricesUpdated > 0) {
                    $parts[] = "{$pricesUpdated} precio(s) actualizado(s)";
                }
                if ($stockUpdated > 0) {
                    $parts[] = "{$stockUpdated} stock(s) actualizado(s)";
                }

                Notification::make()
                    ->success()
                    ->title('Carga Rápida completada')
                    ->body(! empty($parts) ? implode(' · ', $parts) : 'No hubo cambios nuevos.')
                    ->send();
            });
    }

    /**
     * @return array<int, int[]>
     */
    protected static function extractDesiredOptionsMap(array $data): array
    {
        $map = [];
        foreach ($data['attr_options'] ?? [] as $attrId => $optIds) {
            $clean = array_values(array_unique(array_filter(array_map('intval', (array) $optIds))));
            if (! empty($clean)) {
                $map[(int) $attrId] = $clean;
            }
        }

        $extraAttrId = ! empty($data['extra_attribute_id']) ? (int) $data['extra_attribute_id'] : 0;
        $extraOptIds = array_values(array_unique(array_filter(array_map('intval', (array) ($data['extra_option_ids'] ?? [])))));
        if ($extraAttrId > 0 && ! empty($extraOptIds)) {
            $map[$extraAttrId] = array_values(array_unique(array_merge($map[$extraAttrId] ?? [], $extraOptIds)));
        }

        return $map;
    }

    protected static function rebuildLiveVariantRows(Product $product, Get $get, Set $set): void
    {
        $desiredByAttr = self::extractDesiredOptionsMap([
            'attr_options'       => $get('attr_options') ?? [],
            'extra_attribute_id' => $get('extra_attribute_id'),
            'extra_option_ids'   => $get('extra_option_ids') ?? [],
        ]);

        $currentRows = collect($get('variant_rows') ?? []);
        $rowsByCombo = [];
        foreach ($currentRows as $r) {
            if (! empty($r['combo_key'])) {
                $rowsByCombo[(string) $r['combo_key']] = $r;
            }
        }

        $locationId = $get('location_id') ? (int) $get('location_id') : self::defaultStockLocationId($product);
        $existingQtyById = self::loadQuantitiesByLocation($product, $locationId);

        if (empty($desiredByAttr)) {
            $set('variant_rows', [
                [
                    'id'        => $product->id,
                    'combo_key' => '',
                    'label'     => $product->name ?? 'Producto',
                    'cost'      => (float) ($product->cost ?? 0),
                    'price'     => (float) ($product->price ?? 0),
                    'qty'       => $existingQtyById[$product->id] ?? 0,
                ],
            ]);

            return;
        }

        $attributes = Attribute::query()
            ->whereIn('id', array_keys($desiredByAttr))
            ->orderBy('sort')
            ->get();

        $optionLists = [];
        foreach ($attributes as $attr) {
            $optIds = $desiredByAttr[$attr->id] ?? [];
            $opts = AttributeOption::query()->whereIn('id', $optIds)->get();
            $sortedOpts = VariantOrderHelper::sortAttributeOptions($opts, $attr->id);
            if ($sortedOpts->isNotEmpty()) {
                $optionLists[] = $sortedOpts->map(fn ($o) => [
                    'attr_name' => $attr->name,
                    'opt_id'    => (int) $o->id,
                    'opt_name'  => $o->name,
                    'extra'     => (float) ($o->extra_price ?? 0),
                ])->all();
            }
        }

        $combinations = [[]];
        foreach ($optionLists as $list) {
            $next = [];
            foreach ($combinations as $combo) {
                foreach ($list as $item) {
                    $next[] = array_merge($combo, [$item]);
                }
            }
            $combinations = $next;
        }

        // Map existing DB variants by combo_key
        $dbVariantsByKey = [];
        foreach ($product->variants()->with('combinations.productAttributeValue')->get() as $v) {
            $optIds = $v->combinations
                ->map(fn ($c): int => (int) ($c->productAttributeValue?->attribute_option_id ?? 0))
                ->filter()
                ->sort()
                ->values()
                ->all();
            if (! empty($optIds)) {
                $dbVariantsByKey[implode('-', $optIds)] = $v;
            }
        }

        $newRows = [];
        foreach ($combinations as $combo) {
            $optIds = collect($combo)->pluck('opt_id')->sort()->values()->all();
            $comboKey = implode('-', $optIds);
            $labelParts = collect($combo)->map(fn ($c): string => "{$c['attr_name']}: {$c['opt_name']}")->all();
            $label = $product->name.' — '.implode(' · ', $labelParts);

            $prevRow = $rowsByCombo[$comboKey] ?? null;
            $dbVar = $dbVariantsByKey[$comboKey] ?? null;

            $newRows[] = [
                'id'        => $dbVar?->id ?? ($prevRow['id'] ?? 0),
                'combo_key' => $comboKey,
                'label'     => $label,
                'cost'      => $prevRow !== null
                    ? ($prevRow['cost'] ?? (float) ($product->cost ?? 0))
                    : ($dbVar ? (float) ($dbVar->cost ?? 0) : (float) ($product->cost ?? 0)),
                'price'     => $prevRow !== null
                    ? $prevRow['price']
                    : ($dbVar ? (float) ($dbVar->price ?? 0) : (float) ($product->price ?? 0) + collect($combo)->sum('extra')),
                'qty'       => $prevRow !== null
                    ? $prevRow['qty']
                    : ($dbVar ? ($existingQtyById[$dbVar->id] ?? 0) : 0),
            ];
        }

        $set('variant_rows', $newRows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function buildInitialRows(Product $product, ?int $locationId): array
    {
        $orderedVariantIds = VariantOrderHelper::orderedVariantIdsForParent((int) $product->id);
        $variants = $product->variants()
            ->with(['combinations.productAttributeValue.attribute', 'combinations.productAttributeValue.attributeOption'])
            ->get()
            ->keyBy('id');

        $orderedVariants = collect($orderedVariantIds)
            ->map(fn (int $id) => $variants->get($id))
            ->filter()
            ->values();

        $existingByVariant = self::loadQuantitiesByLocation($product, $locationId);

        if ($orderedVariants->isEmpty()) {
            return [
                [
                    'id'        => $product->id,
                    'combo_key' => '',
                    'label'     => $product->name ?? 'Producto',
                    'cost'      => (float) ($product->cost ?? 0),
                    'price'     => (float) ($product->price ?? 0),
                    'qty'       => $existingByVariant[$product->id] ?? 0,
                ],
            ];
        }

        return $orderedVariants->map(function (Product $variant) use ($product, $existingByVariant): array {
            $optIds = $variant->combinations
                ->map(fn ($c): int => (int) ($c->productAttributeValue?->attribute_option_id ?? 0))
                ->filter()
                ->sort()
                ->values()
                ->all();

            return [
                'id'        => $variant->id,
                'combo_key' => implode('-', $optIds),
                'label'     => self::variantDisplayLabel($product, $variant),
                'cost'      => (float) ($variant->cost ?? 0),
                'price'     => (float) ($variant->price ?? 0),
                'qty'       => $existingByVariant[$variant->id] ?? 0,
            ];
        })->all();
    }

    protected static function upsertQuantity(int $productId, int $locationId, ?int $companyId, float $qty): bool
    {
        $existing = ProductQuantity::query()
            ->where('product_id', $productId)
            ->where('location_id', $locationId)
            ->whereNull('package_id')
            ->whereNull('lot_id')
            ->first();

        if ($existing) {
            $prev = (float) $existing->quantity;
            if ($prev === $qty) {
                return false;
            }
            $existing->update([
                'quantity'                => $qty,
                'inventory_diff_quantity' => $qty - $prev,
            ]);

            return true;
        }

        if ($qty <= 0) {
            return false;
        }

        ProductQuantity::create([
            'product_id'              => $productId,
            'location_id'             => $locationId,
            'company_id'              => $companyId,
            'quantity'                => $qty,
            'inventory_diff_quantity' => $qty,
        ]);

        return true;
    }

    protected static function resolveCurrencySymbol(Product $product): string
    {
        $currency = null;
        if (class_exists(\Webkul\Security\Settings\CurrencySettings::class) && class_exists(\Webkul\Support\Models\Currency::class)) {
            try {
                $defaultCurrencyId = app(\Webkul\Security\Settings\CurrencySettings::class)->default_currency_id;
                if ($defaultCurrencyId) {
                    $currency = \Webkul\Support\Models\Currency::where('id', $defaultCurrencyId)->first(['name', 'symbol']);
                }
            } catch (\Throwable) {
            }
        }
        if (! $currency && $product->company) {
            $currency = $product->company->currency;
        }
        if (! $currency && class_exists(\Webkul\Support\Models\Company::class)) {
            $currency = \Webkul\Support\Models\Company::with('currency')->orderBy('id')->first()?->currency;
        }

        return $currency?->symbol ?: ($currency?->name ?: config('app.currency', 'S/'));
    }

    protected static function defaultStockLocationId(Product $product): ?int
    {
        $companyId = $product->company_id ? (int) $product->company_id : null;

        return Warehouse::query()
            ->when($companyId, fn ($query, $id) => $query->where(owned_by_company($id)))
            ->value('lot_stock_location_id');
    }

    /**
     * @return array<int, float>
     */
    protected static function loadQuantitiesByLocation(Product $product, ?int $locationId): array
    {
        if (! $locationId) {
            return [];
        }

        $ids = $product->variants()->pluck('id')->all();
        $ids[] = $product->id;

        return ProductQuantity::query()
            ->whereIn('product_id', $ids)
            ->where('location_id', $locationId)
            ->whereNull('package_id')
            ->whereNull('lot_id')
            ->pluck('quantity', 'product_id')
            ->map(fn ($qty): float => (float) $qty)
            ->all();
    }

    protected static function variantDisplayLabel(Product $parent, Product $variant): string
    {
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

        if (! empty($comboParts)) {
            return $parent->name.' — '.implode(' · ', $comboParts);
        }

        return self::shortVariantLabel($parent, (string) $variant->name);
    }

    protected static function shortVariantLabel(Product $parent, string $fullName): string
    {
        $parentName = (string) ($parent->name ?? '');
        $prefix = $parentName !== '' ? $parentName.' - ' : '';

        if ($prefix !== '' && str_starts_with($fullName, $prefix)) {
            return substr($fullName, strlen($prefix));
        }

        return $fullName;
    }
}
