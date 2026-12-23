<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource\Pages\ViewProductAttribute;

class ViewProductAttributeWithOptions extends ViewProductAttribute
{
    public function getTitle(): string
    {
        return 'Ver';
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 12])
                ->schema([
                    Section::make('General')
                        ->compact()
                        ->schema([
                            TextEntry::make('name')
                                ->label('Nombre')
                                ->weight('bold'),
                            TextEntry::make('type')
                                ->label('Tipo')
                                ->badge(),
                            TextEntry::make('options_count')
                                ->label('Opciones registradas')
                                ->state(fn ($record): int => $record->options()->count()),
                        ])
                        ->columnSpan(['default' => 1, 'lg' => 4]),
                    Section::make('Opciones')
                        ->compact()
                        ->schema([
                            ViewEntry::make('options_table')
                                ->hiddenLabel()
                                ->view('inventories-custom::infolists.attribute-options-table'),
                        ])
                        ->columnSpan(['default' => 1, 'lg' => 8]),
                ])
                ->columnSpanFull(),
        ]);
    }
}
