<?php

namespace Aureus\PosModern\Filament\Overrides;

use Aureus\PosModern\Models\PosModernCategoryColor;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Table;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\ListProductCategories;

class ListProductCategoriesWithColor extends ListProductCategories
{
    public function table(Table $table): Table
    {
        $table = parent::table($table);

        return $table->pushColumns([
            ColorColumn::make('pos_color')
                ->label('Color POS')
                ->state(fn ($record): ?string => PosModernCategoryColor::query()
                    ->where('category_id', $record->id)
                    ->value('color')),
        ]);
    }
}
