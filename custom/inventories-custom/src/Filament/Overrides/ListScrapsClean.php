<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\ScrapResource\Pages\ListScraps;

class ListScrapsClean extends ListScraps
{
    public function getPresetTableViews(): array
    {
        return [];
    }

    public function table(Table $table): Table
    {
        $table = parent::table($table);
        $actions = $table->getRecordActions();
        $compactStyle = 'width: 1%; padding-left: 6px; padding-right: 6px; white-space: nowrap; text-align: center;';

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->extraHeaderAttributes(['style' => $compactStyle])
                    ->extraCellAttributes(['style' => $compactStyle]),
                TextColumn::make('name')
                    ->label('Referencia')
                    ->searchable()
                    ->sortable()
                    ->alignment(Alignment::Center)
                    ->extraHeaderAttributes(['style' => $compactStyle])
                    ->extraCellAttributes(['style' => $compactStyle]),
                TextColumn::make('product.name')
                    ->label('Producto')
                    ->searchable()
                    ->sortable()
                    ->limit(44)
                    ->tooltip(fn ($record): ?string => $record?->product?->name),
                TextColumn::make('qty')
                    ->label('Cant.')
                    ->sortable()
                    ->alignment(Alignment::Center)
                    ->formatStateUsing(fn ($state): string => rtrim(rtrim(number_format((float) ($state ?? 0), 4, '.', ''), '0'), '.') ?: '0')
                    ->extraHeaderAttributes(['style' => $compactStyle, 'title' => 'Cantidad'])
                    ->extraCellAttributes(['style' => $compactStyle]),
                TextColumn::make('state')
                    ->label('Estado')
                    ->badge()
                    ->sortable()
                    ->alignment(Alignment::Center)
                    ->extraHeaderAttributes(['style' => $compactStyle])
                    ->extraCellAttributes(['style' => $compactStyle]),
            ])
            ->recordActions($actions);
    }
}
