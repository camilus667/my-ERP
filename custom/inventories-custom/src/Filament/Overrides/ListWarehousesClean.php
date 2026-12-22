<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\WarehouseResource\Pages\ListWarehouses;

class ListWarehousesClean extends ListWarehouses
{
    public function getTitle(): string
    {
        return 'Almacenes';
    }

    public function table(Table $table): Table
    {
        $table = parent::table($table);
        $existingActions = $table->getRecordActions();

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->state(fn ($record): string => (string) ($record->company?->name ?: $record->name)),
                TextColumn::make('address')
                    ->label('Dirección')
                    ->placeholder('—')
                    ->state(function ($record): ?string {
                        $addr = $record->partnerAddress ?? $record->company?->partner;
                        if (! $addr) {
                            return null;
                        }
                        $parts = array_filter([
                            $addr->street1 ?? null,
                            $addr->street2 ?? null,
                            $addr->city ?? null,
                        ]);

                        return ! empty($parts) ? implode(', ', $parts) : null;
                    }),
            ])
            ->recordActions($existingActions);
    }
}
