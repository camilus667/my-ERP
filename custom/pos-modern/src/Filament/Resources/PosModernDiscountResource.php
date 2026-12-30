<?php

namespace Aureus\PosModern\Filament\Resources;

use Aureus\PosModern\Filament\Resources\PosModernDiscountResource\Pages;
use Aureus\PosModern\Models\PosModernDiscount;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Webkul\PointOfSale\Filament\Admin\Clusters\Configurations;

class PosModernDiscountResource extends Resource
{
    protected static ?string $model = PosModernDiscount::class;

    protected static ?string $cluster = Configurations::class;

    protected static ?string $slug = 'discounts';

    protected static ?int $navigationSort = 3;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Descuentos';

    protected static ?string $modelLabel = 'Descuento';

    protected static ?string $pluralModelLabel = 'Descuentos';

    protected static function isAdminUser(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if (! empty($user->is_default)) {
            return true;
        }

        return method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['Admin', 'admin', 'super_admin', 'Super Admin']);
    }

    public static function canAccess(): bool
    {
        return static::isAdminUser();
    }

    public static function canViewAny(): bool
    {
        return static::isAdminUser();
    }

    public static function canCreate(): bool
    {
        return static::isAdminUser();
    }

    public static function canEdit(Model $record): bool
    {
        return static::isAdminUser();
    }

    public static function canDelete(Model $record): bool
    {
        return static::isAdminUser();
    }

    protected static function resolveCurrencySymbol(): string
    {
        $symbol = null;
        if (class_exists(\Webkul\Security\Settings\CurrencySettings::class) && class_exists(\Webkul\Support\Models\Currency::class)) {
            try {
                $id = app(\Webkul\Security\Settings\CurrencySettings::class)->default_currency_id;
                if ($id) {
                    $symbol = \Webkul\Support\Models\Currency::where('id', $id)->value('symbol');
                }
            } catch (\Throwable) {
            }
        }
        if (! $symbol && class_exists(\Webkul\Support\Services\CompanyContext::class)) {
            $symbol = app(\Webkul\Support\Services\CompanyContext::class)->currentCompany()?->currency?->symbol;
        }

        return $symbol ?: 'S/';
    }

    public static function form(Schema $schema): Schema
    {
        $symbol = static::resolveCurrencySymbol();

        return $schema->components([
            Section::make('Información del descuento')
                ->compact()
                ->extraAttributes(['class' => 'pos-discount-row-section'])
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre')
                        ->placeholder('Ej. VIP 10%')
                        ->required()
                        ->maxLength(255)
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-name']),

                    TextInput::make('value')
                        ->label('Importe')
                        ->numeric()
                        ->minValue(0)
                        ->required()
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-amount']),

                    ToggleButtons::make('type')
                        ->label('Unidad')
                        ->options([
                            'percentage' => '%',
                            'fixed'      => $symbol,
                        ])
                        ->inline()
                        ->default('percentage')
                        ->required()
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-unit']),

                    Select::make('scope')
                        ->label('Tipo de descuento')
                        ->options([
                            'cart' => 'Total del pedido',
                            'line' => 'Cada producto',
                        ])
                        ->native(false)
                        ->default('cart')
                        ->required()
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-scope']),

                    Toggle::make('requires_pin')
                        ->label('PIN')
                        ->default(false)
                        ->inline(false)
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-toggle']),

                    Toggle::make('is_active')
                        ->label('Habilitado')
                        ->default(true)
                        ->inline(false)
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-toggle']),
                ]),

            Section::make('Validez')
                ->compact()
                ->columns(12)
                ->schema([
                    Toggle::make('configure_validity')
                        ->label('Configurar validez (fechas, días y horario)')
                        ->dehydrated(false)
                        ->live()
                        ->inline(true)
                        ->afterStateHydrated(function (Toggle $component, ?PosModernDiscount $record): void {
                            if ($record) {
                                $component->state(
                                    filled($record->starts_at)
                                    || filled($record->ends_at)
                                    || ! empty($record->schedule_days)
                                    || filled($record->schedule_start_time)
                                    || filled($record->schedule_end_time)
                                );
                            }
                        })
                        ->columnSpanFull(),

                    DateTimePicker::make('starts_at')
                        ->label('Fecha y hora de inicio')
                        ->seconds(false)
                        ->visible(fn (Get $get): bool => (bool) $get('configure_validity'))
                        ->columnSpan(['default' => 12, 'md' => 3]),

                    DateTimePicker::make('ends_at')
                        ->label('Fecha y hora de fin')
                        ->seconds(false)
                        ->visible(fn (Get $get): bool => (bool) $get('configure_validity'))
                        ->columnSpan(['default' => 12, 'md' => 3]),

                    TimePicker::make('schedule_start_time')
                        ->label('Horario desde')
                        ->seconds(false)
                        ->placeholder('00:00')
                        ->visible(fn (Get $get): bool => (bool) $get('configure_validity'))
                        ->columnSpan(['default' => 6, 'md' => 3]),

                    TimePicker::make('schedule_end_time')
                        ->label('Horario hasta')
                        ->seconds(false)
                        ->placeholder('23:59')
                        ->visible(fn (Get $get): bool => (bool) $get('configure_validity'))
                        ->columnSpan(['default' => 6, 'md' => 3]),

                    CheckboxList::make('schedule_days')
                        ->label('Días aplicables (vacío = todos los días)')
                        ->options([
                            '1' => 'Lunes',
                            '2' => 'Martes',
                            '3' => 'Miércoles',
                            '4' => 'Jueves',
                            '5' => 'Viernes',
                            '6' => 'Sábado',
                            '7' => 'Domingo',
                        ])
                        ->columns(['default' => 2, 'sm' => 4, 'md' => 7])
                        ->visible(fn (Get $get): bool => (bool) $get('configure_validity'))
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $symbol = static::resolveCurrencySymbol();

        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('value')
                    ->label('Importe')
                    ->formatStateUsing(fn ($state, PosModernDiscount $record): string => $record->type === 'fixed'
                        ? "{$symbol} " . number_format((float) $state, 2, '.', ',')
                        : rtrim(rtrim(number_format((float) $state, 2, '.', ''), '0'), '.') . '%'),

                TextColumn::make('scope')
                    ->label('Tipo de descuento')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'line' ? 'Cada producto' : 'Total del pedido')
                    ->color(fn (string $state): string => $state === 'line' ? 'warning' : 'info'),

                IconColumn::make('requires_pin')
                    ->label('PIN')
                    ->boolean(),

                IconColumn::make('is_active')
                    ->label('Habilitado')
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
