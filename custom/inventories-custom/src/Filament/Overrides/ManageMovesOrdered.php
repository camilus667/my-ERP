<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\InventoriesCustom\Support\VariantOrderHelper;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Inventory\Enums\LocationType;
use Webkul\Inventory\Enums\MoveState;
use Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageMoves;
use Webkul\TableViews\Filament\Components\PresetView;

class ManageMovesOrdered extends ManageMoves
{
    use HidesRedundantProductTabs;

    public function getPresetTableViews(): array
    {
        return [
            'incoming_moves' => PresetView::make('Entradas')
                ->favorite()
                ->icon('heroicon-o-arrow-down-tray')
                ->modifyQueryUsing(function (Builder $query): void {
                    $query->where('state', MoveState::DONE)
                        ->whereHas('destinationLocation', fn (Builder $q): Builder => $q->where('type', LocationType::INTERNAL))
                        ->whereDoesntHave('sourceLocation', fn (Builder $q): Builder => $q->where('type', LocationType::INTERNAL));
                }),
            'outgoing_moves' => PresetView::make('Salidas')
                ->favorite()
                ->icon('heroicon-o-arrow-up-tray')
                ->modifyQueryUsing(function (Builder $query): void {
                    $query->where('state', MoveState::DONE)
                        ->whereHas('sourceLocation', fn (Builder $q): Builder => $q->where('type', LocationType::INTERNAL))
                        ->whereDoesntHave('destinationLocation', fn (Builder $q): Builder => $q->where('type', LocationType::INTERNAL));
                }),
        ];
    }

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
