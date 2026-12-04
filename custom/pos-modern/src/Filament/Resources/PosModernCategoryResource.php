<?php

namespace Aureus\PosModern\Filament\Resources;

use Aureus\PosModern\Filament\Resources\PosModernCategoryResource\Pages;
use Aureus\PosModern\Models\PosModernCategoryColor;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Webkul\Product\Models\Category;

class PosModernCategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static ?string $navigationLabel = 'Categorías POS';

    protected static ?string $modelLabel = 'Categoría';

    protected static ?string $pluralModelLabel = 'Categorías POS';

    protected static string|\UnitEnum|null $navigationGroup = 'Point of Sale';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Categoría y Color en POS')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre de categoría')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),

                    Select::make('parent_id')
                        ->label('Categoría padre')
                        ->relationship('parent', 'full_name')
                        ->default(1)
                        ->searchable()
                        ->preload(),

                    ColorPicker::make('pos_color')
                        ->label('Color representativo (RGB)')
                        ->rgb()
                        ->helperText('Este color se aplicará al chip de la categoría en el POS Moderno con contraste automático.')
                        ->dehydrated(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('full_name')
                    ->label('Categoría')
                    ->searchable()
                    ->sortable(),

                ColorColumn::make('pos_color')
                    ->label('Color POS')
                    ->state(fn (Category $record): ?string => PosModernCategoryColor::query()
                        ->where('category_id', $record->id)
                        ->value('color')),

                TextColumn::make('products_count')
                    ->label('Productos')
                    ->counts('products'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPosModernCategories::route('/'),
            'create' => Pages\CreatePosModernCategory::route('/create'),
            'edit'   => Pages\EditPosModernCategory::route('/{record}/edit'),
        ];
    }
}
