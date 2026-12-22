<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Inventory\Enums\LocationType;
use Webkul\Inventory\Enums\MoveState;
use Webkul\Inventory\Enums\OperationType;
use Webkul\Inventory\Filament\Clusters\Reporting\Resources\MoveResource\Pages\ManageMoves;
use Webkul\Product\Models\Category;
use Webkul\TableViews\Filament\Components\PresetView;

class ReportingManageMovesClean extends ManageMoves
{
    public function getTitle(): string
    {
        return 'Movimientos';
    }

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
        $compactStyle = 'width: 1%; padding-left: 6px; padding-right: 6px; white-space: nowrap; text-align: center;';

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['product.category', 'sourceLocation', 'destinationLocation', 'creator', 'operation.operationType'])
                ->where('state', MoveState::DONE))
            ->defaultSort('scheduled_at', 'desc')
            ->groups([
                Group::make('product.name')
                    ->label('Producto'),
                Group::make('scheduled_at')
                    ->label('Fecha')
                    ->date(),
                Group::make('product.category.name')
                    ->label('Categoría'),
            ])
            ->columns([
                TextColumn::make('scheduled_at')
                    ->label('Fecha')
                    ->sortable()
                    ->dateTime('d/m/Y H:i')
                    ->extraHeaderAttributes(['style' => $compactStyle])
                    ->extraCellAttributes(['style' => $compactStyle]),
                TextColumn::make('product.name')
                    ->label('Producto')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->limit(44)
                    ->tooltip(fn ($record): ?string => $record?->product?->name),
                TextColumn::make('tipo_movimiento')
                    ->label('Tipo')
                    ->badge()
                    ->alignment(Alignment::Center)
                    ->state(function ($record): string {
                        $src = $record->sourceLocation?->type;
                        $dst = $record->destinationLocation?->type;
                        $opType = $record->operation?->operationType?->type;

                        if ($opType === OperationType::INCOMING || ($dst === LocationType::INTERNAL && $src !== LocationType::INTERNAL)) {
                            return 'Entrada';
                        }
                        if ($opType === OperationType::OUTGOING || ($src === LocationType::INTERNAL && $dst !== LocationType::INTERNAL)) {
                            return 'Salida';
                        }

                        return 'Ajuste';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Entrada' => 'success',
                        'Salida' => 'danger',
                        default => 'gray',
                    })
                    ->extraHeaderAttributes(['style' => $compactStyle])
                    ->extraCellAttributes(['style' => $compactStyle]),
                TextColumn::make('uom_qty')
                    ->label('Cant.')
                    ->sortable()
                    ->alignment(Alignment::Center)
                    ->formatStateUsing(function ($state, $record): string {
                        $num = (float) ($state ?? 0);
                        $clean = rtrim(rtrim(number_format($num, 4, '.', ''), '0'), '.');
                        $dst = $record->destinationLocation?->type;
                        $src = $record->sourceLocation?->type;

                        if ($dst === LocationType::INTERNAL && $src !== LocationType::INTERNAL) {
                            return "+{$clean}";
                        }
                        if ($src === LocationType::INTERNAL && $dst !== LocationType::INTERNAL) {
                            return "-{$clean}";
                        }

                        return $clean;
                    })
                    ->color(fn ($record): string => $record->destinationLocation?->type === LocationType::INTERNAL ? 'success' : 'danger')
                    ->extraHeaderAttributes(['style' => $compactStyle, 'title' => 'Cantidad'])
                    ->extraCellAttributes(['style' => $compactStyle]),
                TextColumn::make('reference')
                    ->label('Origen')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->extraHeaderAttributes(['style' => $compactStyle])
                    ->extraCellAttributes(['style' => $compactStyle]),
                TextColumn::make('creator.name')
                    ->label('Usuario')
                    ->sortable()
                    ->placeholder('—')
                    ->alignment(Alignment::Center)
                    ->extraHeaderAttributes(['style' => $compactStyle])
                    ->extraCellAttributes(['style' => $compactStyle]),
            ])
            ->filters([
                Filter::make('fecha')
                    ->label('Rango de fechas')
                    ->form([
                        DatePicker::make('desde')->label('Desde'),
                        DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['desde'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('scheduled_at', '>=', $date))
                            ->when($data['hasta'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('scheduled_at', '<=', $date));
                    }),
                SelectFilter::make('category_id')
                    ->label('Categoría')
                    ->options(fn (): array => Category::query()
                        ->where('name', '!=', 'All')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->preload()
                    ->query(fn (Builder $query, array $data): Builder => empty($data['value'])
                        ? $query
                        : $query->whereHas('product', fn (Builder $q): Builder => $q->where('category_id', $data['value']))),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
