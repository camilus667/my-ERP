<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\PosModern\Models\PosModernCategoryColor;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\ListProductCategories;

class ListProductCategoriesWithColor extends ListProductCategories
{
    public function table(Table $table): Table
    {
        $table = parent::table($table);

        $existingActions = $table->getRecordActions();

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('name', '!=', 'All'))
            ->defaultSort('full_name')
            ->columns([
                TextColumn::make('name')
                    ->label('Categoría')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(function ($state, $record): string {
                        $full = (string) ($record->full_name ?? '');
                        $depth = max(0, substr_count($full, ' / ') - (str_starts_with($full, 'All / ') ? 1 : 0));

                        return $depth > 0 ? str_repeat('↳ ', min($depth, 3)).$state : (string) $state;
                    }),
                TextColumn::make('parent.name')
                    ->label('Superior')
                    ->placeholder('—')
                    ->sortable()
                    ->alignment(Alignment::Center)
                    ->formatStateUsing(fn ($state): string => ($state && $state !== 'All') ? (string) $state : '—'),
                TextColumn::make('products_count')
                    ->label('Productos')
                    ->counts('products')
                    ->sortable()
                    ->alignment(Alignment::Center),
                ColorColumn::make('pos_color')
                    ->label('Color POS')
                    ->alignment(Alignment::Center)
                    ->state(fn ($record): ?string => PosModernCategoryColor::query()
                        ->where('category_id', $record->id)
                        ->value('color')),
            ])
            ->recordActions($existingActions);
    }
}
