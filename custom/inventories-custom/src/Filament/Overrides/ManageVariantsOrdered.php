<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\InventoriesCustom\Filament\Actions\QuickProductSetupAction;
use Aureus\InventoriesCustom\Support\VariantOrderHelper;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageVariants;

class ManageVariantsOrdered extends ManageVariants
{
    use HidesRedundantProductTabs;
    use RelabelsReferenceField;
    use SimplifiesProductForm;
    use SimplifiesProductInfolist;

    public function form(Schema $schema): Schema
    {
        return $this->simplifyProductForm(self::relabelReferenceInSchema(parent::form($schema)));
    }

    public function infolist(Schema $schema): Schema
    {
        return $this->simplifyProductInfolist(parent::infolist($schema));
    }

    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['inv-variants-page']);
    }

    protected function getHeaderActions(): array
    {
        return array_merge(
            [QuickProductSetupAction::make(fn () => $this->getOwnerRecord())],
            parent::getHeaderActions(),
        );
    }

    public function table(Table $table): Table
    {
        $table = self::relabelReferenceInTable(parent::table($table));
        $compactStyle = 'width: 1%; padding-left: 6px; padding-right: 6px; white-space: nowrap; text-align: center;';

        $columns = $table->getColumns();
        if (isset($columns['combinations'])) {
            $columns['combinations']
                ->label('Variante')
                ->extraHeaderAttributes(['style' => 'width: 1%; padding-left: 6px; padding-right: 6px; white-space: nowrap;'])
                ->extraCellAttributes(['style' => 'width: 1%; padding-left: 6px; padding-right: 6px; white-space: nowrap;']);
        }
        if (isset($columns['barcode'])) {
            $columns['barcode']
                ->label('Cod. Barras')
                ->extraHeaderAttributes(['style' => $compactStyle, 'title' => 'Código de barras'])
                ->extraCellAttributes(['style' => $compactStyle]);
        }
        if (isset($columns['category.name'])) {
            $columns['category.name']
                ->extraHeaderAttributes(['style' => $compactStyle])
                ->extraCellAttributes(['style' => $compactStyle]);
        }
        $table->columns($columns);

        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                return VariantOrderHelper::applyVariantOrderToQuery(
                    $query,
                    (int) $this->getOwnerRecord()->id,
                    'products_products.id'
                );
            });
    }
}
