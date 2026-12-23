<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\InventoriesCustom\Filament\Actions\QuickProductSetupAction;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\Inventory\Enums\LocationType;
use Webkul\Inventory\Filament\Clusters\Reporting\Resources\QuantityResource\Pages\ManageQuantities;
use Webkul\Inventory\Models\Product;
use Webkul\Product\Models\Category;
use Webkul\Security\Settings\CurrencySettings;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Currency;
use Webkul\Support\Services\CompanyContext;
use Webkul\TableViews\Filament\Components\PresetView;

class ReportingManageQuantitiesClean extends ManageQuantities
{
    /** @var array<int, float>|null */
    private ?array $stockByProductId = null;

    public function getTitle(): string
    {
        return 'Stock actual';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getTableQuery(): Builder
    {
        return Product::query()
            ->whereNull('parent_id')
            ->with(['category', 'variants'])
            ->withCount('variants');
    }

    protected function makeTable(): Table
    {
        return $this->makeBaseTable()
            ->query(fn (): Builder => $this->getTableQuery())
            ->modifyQueryUsing($this->modifyQueryWithActiveTab(...));
    }

    public function getPresetTableViews(): array
    {
        $stockSql = "
            COALESCE(
                CASE WHEN EXISTS (SELECT 1 FROM products_products v WHERE v.parent_id = products_products.id AND v.deleted_at IS NULL)
                THEN (
                    SELECT SUM(pq.quantity)
                    FROM inventories_product_quantities pq
                    JOIN inventories_locations loc ON loc.id = pq.location_id AND loc.type = '".LocationType::INTERNAL->value."' AND loc.is_scrap = false
                    JOIN products_products v ON v.id = pq.product_id
                    WHERE v.parent_id = products_products.id AND v.deleted_at IS NULL
                )
                ELSE (
                    SELECT SUM(pq.quantity)
                    FROM inventories_product_quantities pq
                    JOIN inventories_locations loc ON loc.id = pq.location_id AND loc.type = '".LocationType::INTERNAL->value."' AND loc.is_scrap = false
                    WHERE pq.product_id = products_products.id
                )
                END, 0
            )
        ";

        return [
            'with_stock' => PresetView::make('Con stock')
                ->favorite()
                ->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereRaw("{$stockSql} > 0")),
            'low_stock' => PresetView::make('Stock bajo')
                ->favorite()
                ->icon('heroicon-o-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereRaw("{$stockSql} <= 5")),
        ];
    }

    public function table(Table $table): Table
    {
        $currencySymbol = $this->resolveCurrencySymbol();
        $compactStyle = 'width: 1%; padding-left: 6px; padding-right: 6px; white-space: nowrap; text-align: center;';

        return $table
            ->modelLabel('producto')
            ->pluralModelLabel('productos')
            ->defaultSort('name')
            ->groups([
                Group::make('category.name')
                    ->label('Categoría'),
            ])
            ->columns([
                TextColumn::make('reference')
                    ->label('Cod')
                    ->searchable()
                    ->placeholder('—')
                    ->alignment(Alignment::Center)
                    ->extraHeaderAttributes(['style' => $compactStyle, 'title' => 'Código'])
                    ->extraCellAttributes(['style' => $compactStyle]),
                TextColumn::make('name')
                    ->label('Producto')
                    ->searchable()
                    ->sortable()
                    ->limit(44)
                    ->tooltip(fn ($record): ?string => $record?->name)
                    ->url(fn ($record): string => url("/admin/inventory/products/products/{$record->id}/edit")),
                TextColumn::make('category.name')
                    ->label('Categoría')
                    ->placeholder('—')
                    ->alignment(Alignment::Center)
                    ->formatStateUsing(fn ($state): string => $this->translateCategoryName($state)),
                ViewColumn::make('variants_count')
                    ->label('Variantes')
                    ->counts('variants')
                    ->sortable()
                    ->alignment(Alignment::Center)
                    ->disabledClick()
                    ->view('inventories-custom::tables.variants-toggle')
                    ->extraHeaderAttributes(['style' => $compactStyle])
                    ->extraCellAttributes(['style' => $compactStyle]),
                TextColumn::make('disp')
                    ->label('Disp.')
                    ->alignment(Alignment::Center)
                    ->badge()
                    ->state(fn ($record): float => $this->productTotalQty($record))
                    ->color(fn ($state): string => match (true) {
                        (float) $state <= 0 => 'danger',
                        (float) $state <= 5 => 'warning',
                        default => 'success',
                    })
                    ->formatStateUsing(fn ($state): string => $this->formatCleanQty($state))
                    ->extraHeaderAttributes(['style' => $compactStyle, 'title' => 'Disponible'])
                    ->extraCellAttributes(['style' => $compactStyle]),
                TextColumn::make('cost')
                    ->label("Costo {$currencySymbol}")
                    ->placeholder('—')
                    ->alignment(Alignment::Center)
                    ->state(fn ($record): string => $this->formatPriceOrRange($record, 'cost'))
                    ->extraHeaderAttributes(['class' => 'saas-money-col', 'style' => 'width: 1%; min-width: 118px; padding-left: 14px; padding-right: 14px; white-space: nowrap; text-align: center;'])
                    ->extraCellAttributes(['class' => 'saas-money-col', 'style' => 'width: 1%; min-width: 118px; padding-left: 14px; padding-right: 14px; white-space: nowrap; text-align: center;']),
                TextColumn::make('total_costo')
                    ->label("Total Costo {$currencySymbol}")
                    ->alignment(Alignment::Center)
                    ->state(fn ($record): float => $this->productTotalValue($record, 'cost'))
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, '.', ','))
                    ->extraHeaderAttributes(['class' => 'saas-money-col', 'style' => 'width: 1%; min-width: 118px; padding-left: 14px; padding-right: 14px; white-space: nowrap; text-align: center;', 'title' => 'Suma de disponible × costo unitario'])
                    ->extraCellAttributes(['class' => 'saas-money-col', 'style' => 'width: 1%; min-width: 118px; padding-left: 14px; padding-right: 14px; white-space: nowrap; text-align: center;']),
                TextColumn::make('price')
                    ->label("Precio {$currencySymbol}")
                    ->placeholder('—')
                    ->alignment(Alignment::Center)
                    ->state(fn ($record): string => $this->formatPriceOrRange($record, 'price'))
                    ->extraHeaderAttributes(['class' => 'saas-money-col', 'style' => 'width: 1%; min-width: 118px; padding-left: 14px; padding-right: 14px; white-space: nowrap; text-align: center;'])
                    ->extraCellAttributes(['class' => 'saas-money-col', 'style' => 'width: 1%; min-width: 118px; padding-left: 14px; padding-right: 14px; white-space: nowrap; text-align: center;']),
                TextColumn::make('total_venta')
                    ->label("Total Venta {$currencySymbol}")
                    ->alignment(Alignment::Center)
                    ->state(fn ($record): float => $this->productTotalValue($record, 'price'))
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, '.', ','))
                    ->extraHeaderAttributes(['class' => 'saas-money-col', 'style' => 'width: 1%; min-width: 118px; padding-left: 14px; padding-right: 14px; white-space: nowrap; text-align: center;', 'title' => 'Suma de disponible × precio unitario'])
                    ->extraCellAttributes(['class' => 'saas-money-col', 'style' => 'width: 1%; min-width: 118px; padding-left: 14px; padding-right: 14px; white-space: nowrap; text-align: center;']),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Categoría')
                    ->options(fn (): array => Category::query()
                        ->where('name', '!=', 'All')
                        ->orderBy('name')
                        ->get(['id', 'name'])
                        ->mapWithKeys(fn ($c): array => [$c->id => $this->translateCategoryName($c->name)])
                        ->all())
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                QuickProductSetupAction::make()->iconButton()->tooltip('Carga Rápida'),
            ])
            ->toolbarActions([]);
    }

    /**
     * @return array<int, float>
     */
    private function getStockMap(): array
    {
        if ($this->stockByProductId !== null) {
            return $this->stockByProductId;
        }

        $this->stockByProductId = DB::table('inventories_product_quantities as pq')
            ->join('inventories_locations as loc', 'loc.id', '=', 'pq.location_id')
            ->where('loc.type', LocationType::INTERNAL->value)
            ->where('loc.is_scrap', false)
            ->selectRaw('pq.product_id, SUM(pq.quantity) as total_qty')
            ->groupBy('pq.product_id')
            ->pluck('total_qty', 'pq.product_id')
            ->map(fn ($v): float => (float) $v)
            ->all();

        return $this->stockByProductId;
    }

    private function productTotalQty(Product $product): float
    {
        $map = $this->getStockMap();

        if ($product->variants->isNotEmpty()) {
            return (float) $product->variants->sum(fn ($variant): float => (float) ($map[$variant->id] ?? 0));
        }

        return (float) ($map[$product->id] ?? 0);
    }

    private function productTotalValue(Product $product, string $field): float
    {
        $map = $this->getStockMap();

        if ($product->variants->isNotEmpty()) {
            return (float) $product->variants->sum(function ($variant) use ($field, $map): float {
                $qty = (float) ($map[$variant->id] ?? 0);

                return $qty * (float) ($variant->{$field} ?? 0);
            });
        }

        $qty = (float) ($map[$product->id] ?? 0);

        return $qty * (float) ($product->{$field} ?? 0);
    }

    private function formatPriceOrRange(Product $product, string $field): string
    {
        if ($product->variants->isNotEmpty()) {
            $values = $product->variants
                ->pluck($field)
                ->filter(fn ($v): bool => $v !== null && $v !== '')
                ->map(fn ($v): float => (float) $v);

            if ($values->isNotEmpty()) {
                $min = $values->min();
                $max = $values->max();

                return abs($min - $max) > 0.0001
                    ? number_format($min, 2, '.', ',').' – '.number_format($max, 2, '.', ',')
                    : number_format($min, 2, '.', ',');
            }
        }

        $value = $product->{$field};

        return ($value === null || $value === '') ? '—' : number_format((float) $value, 2, '.', ',');
    }

    private function translateCategoryName(?string $name): string
    {
        if (! $name || $name === 'All') {
            return '—';
        }

        return match ($name) {
            'Consumable' => 'Consumibles',
            'Expenses' => 'Gastos',
            'Home Construction' => 'Construcción',
            'Internal' => 'Interno',
            'Saleable' => 'Vendibles',
            'Office Furniture' => 'Muebles de oficina',
            'Outdoor furniture' => 'Muebles de exterior',
            'Services' => 'Servicios',
            default => $name,
        };
    }

    private function formatCleanQty($value): string
    {
        $num = (float) ($value ?? 0);

        return rtrim(rtrim(number_format($num, 4, '.', ''), '0'), '.');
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
