<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\InventoriesCustom\Filament\Actions\QuickProductSetupAction;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ListProducts;

class ListProductsWithQuickSetup extends ListProducts
{
    use RelabelsReferenceField;

    public function getPresetTableViews(): array
    {
        $hiddenLabels = ['favorites', 'favoritos', 'gestión de inventario', 'gestion de inventario', 'inventory management', 'tpv', 'pos'];

        return array_filter(
            parent::getPresetTableViews(),
            function ($view, $key) use ($hiddenLabels): bool {
                if ($key === 'favorites_products') {
                    return false;
                }
                $label = mb_strtolower(trim((string) (method_exists($view, 'getLabel') ? $view->getLabel() : '')));

                return ! in_array($label, $hiddenLabels, true);
            },
            ARRAY_FILTER_USE_BOTH
        );
    }

    public function table(Table $table): Table
    {
        $table = self::relabelReferenceInTable(parent::table($table));

        $columns = $table->getColumns();
        if (isset($columns['variants_count'])) {
            $columns['variants_count'] = ViewColumn::make('variants_count')
                ->label('Variantes')
                ->counts('variants')
                ->sortable()
                ->alignment(Alignment::Center)
                ->disabledClick()
                ->view('inventories-custom::tables.variants-toggle');
            $table->columns($columns);
        }

        return $table->recordActions(array_merge(
            [QuickProductSetupAction::make()->iconButton()->tooltip('Carga Rápida')],
            $table->getRecordActions()
        ));
    }
}
