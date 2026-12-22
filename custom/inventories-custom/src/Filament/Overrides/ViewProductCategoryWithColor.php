<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\PosModern\Models\PosModernCategoryColor;
use Filament\Infolists\Components\ColorEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\ViewProductCategory;

class ViewProductCategoryWithColor extends ViewProductCategory
{
    public function getTitle(): string
    {
        return 'Ver';
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'md' => 12])
                ->schema([
                    Section::make('Datos de la categoría')
                        ->compact()
                        ->schema([
                            Grid::make(['default' => 1, 'sm' => 3])
                                ->schema([
                                    TextEntry::make('name')
                                        ->label('Nombre')
                                        ->weight('bold'),
                                    TextEntry::make('parent.name')
                                        ->label('Categoría padre')
                                        ->formatStateUsing(fn ($state): string => ($state && $state !== 'All') ? (string) $state : '—')
                                        ->placeholder('—'),
                                    TextEntry::make('products_count')
                                        ->label('Productos')
                                        ->state(fn ($record): string => (string) ($record?->products()->count() ?? 0)),
                                ]),
                        ])
                        ->columnSpan(['default' => 1, 'md' => 8]),
                    Section::make('Color en POS')
                        ->compact()
                        ->schema([
                            ColorEntry::make('pos_color')
                                ->label('Color representativo')
                                ->state(fn ($record): ?string => $record
                                    ? PosModernCategoryColor::query()->where('category_id', $record->id)->value('color')
                                    : null)
                                ->placeholder('Sin color'),
                        ])
                        ->columnSpan(['default' => 1, 'md' => 4]),
                ])
                ->columnSpanFull(),
        ]);
    }
}
