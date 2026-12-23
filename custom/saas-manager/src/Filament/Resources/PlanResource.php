<?php

namespace Aureus\SaasManager\Filament\Resources;

use Aureus\SaasManager\Filament\Resources\PlanResource\Pages;
use Aureus\SaasManager\Models\Plan;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Planes';

    protected static ?string $modelLabel = 'plan';

    protected static ?string $pluralModelLabel = 'planes';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required(),
            TextInput::make('slug')->label('Slug')->required()->unique(ignoreRecord: true),
            TextInput::make('price')->label('Precio')->numeric()->default(0),
            TextInput::make('max_users')->label('Máx. usuarios')->numeric()->default(5),
            TextInput::make('max_branches')->label('Máx. sucursales')->numeric()->default(1),
            Toggle::make('is_active')->label('Activo')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('price')
                    ->label('Precio US$')
                    ->alignment(Alignment::Center)
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => number_format((float) ($state ?? 0), 2, '.', ',')),
                TextColumn::make('max_users')
                    ->label('Usuarios')
                    ->alignment(Alignment::Center)
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Activo')
                    ->alignment(Alignment::Center)
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlans::route('/'),
            'create' => Pages\CreatePlan::route('/create'),
            'edit' => Pages\EditPlan::route('/{record}/edit'),
        ];
    }
}
