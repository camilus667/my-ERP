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

    public function table(Table $table): Table
    {
        $table = self::relabelReferenceInTable(parent::table($table));

        return $table
            ->headerActions(array_merge(
                [QuickProductSetupAction::make(fn () => $this->getOwnerRecord())],
                $table->getHeaderActions()
            ))
            ->modifyQueryUsing(function (Builder $query): Builder {
                return VariantOrderHelper::applyVariantOrderToQuery(
                    $query,
                    (int) $this->getOwnerRecord()->id,
                    'products_products.id'
                );
            });
    }
}
