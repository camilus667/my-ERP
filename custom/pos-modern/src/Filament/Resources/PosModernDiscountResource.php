<?php

namespace Aureus\PosModern\Filament\Resources;

use Aureus\PosModern\Filament\Resources\PosModernDiscountResource\Pages;
use Aureus\PosModern\Models\PosModernDiscount;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PosModernDiscountResource extends Resource
{
    protected static ?string $model = PosModernDiscount::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Descuentos POS';

    protected static ?string $modelLabel = 'Descuento POS';

    protected static ?string $pluralModelLabel = 'Descuentos POS';

    protected static string|\UnitEnum|null $navigationGroup = 'Point of Sale';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Regla de descuento')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre')
                        ->placeholder('Ej. Cliente VIP 10%')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('code')
                        ->label('Código / Cupón (opcional)')
                        ->placeholder('Ej. VIP10')
                        ->maxLength(64),

                    Select::make('type')
                        ->label('Tipo de descuento')
                        ->options([
                            'percentage' => 'Porcentaje (%)',
                            'fixed'      => 'Monto fijo',
                        ])
                        ->default('percentage')
                        ->required(),

                    TextInput::make('value')
                        ->label('Valor')
                        ->numeric()
                        ->minValue(0)
                        ->required(),

                    Select::make('scope')
                        ->label('Aplicación')
                        ->options([
                            'cart' => 'Total del carrito',
                            'line' => 'Por línea de producto',
                        ])
                        ->default('cart')
                        ->required(),

                    TextInput::make('min_amount')
                        ->label('Compra mínima')
                        ->numeric()
                        ->default(0)
                        ->minValue(0),

                    TextInput::make('max_discount_amount')
                        ->label('Tope máximo de descuento (opcional)')
                        ->numeric()
                        ->minValue(0),

                    TextInput::make('sort')
                        ->label('Orden')
                        ->numeric()
                        ->default(0),

                    DateTimePicker::make('starts_at')
                        ->label('Válido desde'),

                    DateTimePicker::make('ends_at')
                        ->label('Válido hasta'),

                    Toggle::make('requires_pin')
                        ->label('Requiere PIN de supervisor')
                        ->default(false),

                    Toggle::make('is_active')
                        ->label('Activo')
                        ->default(true),

                    Textarea::make('description')
                        ->label('Descripción')
                        ->columnSpanFull()
                        ->rows(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('code')
                    ->label('Cupón')
                    ->badge()
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('type')
                    ->label('Tipo')
                    ->formatStateUsing(fn (string $state): string => $state === 'fixed' ? 'Fijo' : '%'),

                TextColumn::make('value')
                    ->label('Valor')
                    ->numeric(2),

                TextColumn::make('min_amount')
                    ->label('Mínimo')
                    ->numeric(2),

                IconColumn::make('requires_pin')
                    ->label('PIN')
                    ->boolean(),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPosModernDiscounts::route('/'),
            'create' => Pages\CreatePosModernDiscount::route('/create'),
            'edit'   => Pages\EditPosModernDiscount::route('/{record}/edit'),
        ];
    }
}
