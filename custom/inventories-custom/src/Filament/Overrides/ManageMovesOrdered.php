<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\InventoriesCustom\Support\VariantOrderHelper;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageMoves;

class ManageMovesOrdered extends ManageMoves
{
    use HidesRedundantProductTabs;
    public function table(Table $table): Table
    {
        $table = parent::table($table);

        if ($this->getOwnerRecord()->is_configurable) {
            $table->modifyQueryUsing(function (Builder $query): Builder {
                return VariantOrderHelper::applyVariantOrderToQuery(
                    $query,
                    (int) $this->getOwnerRecord()->id,
                    'inventories_move_lines.product_id'
                );
            });
        }

        return $table;
    }
}
