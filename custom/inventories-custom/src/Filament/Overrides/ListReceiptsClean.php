<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Inventory\Enums\OperationState;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Pages\ListReceipts;
use Webkul\TableViews\Filament\Components\PresetView;

class ListReceiptsClean extends ListReceipts
{
    public function getPresetTableViews(): array
    {
        return [];
    }

    public function table(Table $table): Table
    {
        $table = parent::table($table);

        $columns = $table->getColumns();
        unset($columns['is_favorite'], $columns['company.name']);

        return $table
            ->columns($columns)
            ->defaultSort('scheduled_at', 'desc');
    }
}
