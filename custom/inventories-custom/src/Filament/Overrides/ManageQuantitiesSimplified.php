<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\InventoriesCustom\Filament\Actions\QuickProductSetupAction;
use Aureus\InventoriesCustom\Support\VariantOrderHelper;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Inventory\Enums\ProductTracking;
use Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageQuantities;

class ManageQuantitiesSimplified extends ManageQuantities
{
    public function table(Table $table): Table
    {
        $table = parent::table($table);

        $quantityColumn = $table->getColumn('quantity');
        if ($quantityColumn instanceof TextInputColumn) {
            $quantityColumn
                ->rules([
                    'numeric',
                    'min:0',
                    'max:'.($this->getOwnerRecord()->tracking == ProductTracking::SERIAL ? '1' : '999999999'),
                ])
                ->step('any');
        }

        $reservedColumn = $table->getColumn('reserved_quantity');
        if ($reservedColumn instanceof TextColumn) {
            $reservedColumn->formatStateUsing(fn ($state): string => self::formatCleanQty($state));
        }

        $existingHeaderActions = $table->getHeaderActions();
        $quickAction = QuickProductSetupAction::make(fn () => $this->getOwnerRecord());

        if ($this->getOwnerRecord()->is_configurable) {
            $table->modifyQueryUsing(function (Builder $query): Builder {
                return VariantOrderHelper::applyVariantOrderToQuery(
                    $query,
                    (int) $this->getOwnerRecord()->id,
                    'inventories_product_quantities.product_id'
                );
            });
        }

        return $table->headerActions(array_merge([$quickAction], $existingHeaderActions));
    }

    public static function formatCleanQty(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        $num = (float) $value;

        return fmod($num, 1.0) === 0.0
            ? (string) (int) $num
            : rtrim(rtrim(number_format($num, 4, '.', ''), '0'), '.');
    }
}
