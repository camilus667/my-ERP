<?php

namespace Aureus\SaasManager\Filament\Tenant\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Partner\Enums\AccountType;
use Webkul\Support\Models\Company;

class RetailPartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        $defaultCountryId = Company::query()->orderBy('id')->value('country_id');

        return $schema
            ->components([
                Section::make('Información del contacto')
                    ->schema([
                        Hidden::make('account_type')
                            ->default(AccountType::INDIVIDUAL->value),
                        Hidden::make('country_id')
                            ->default($defaultCountryId),

                        // Fila 1
                        TextInput::make('name')
                            ->label('Nombre / Razón social')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Ej. Juan Pérez o Distribuidora Central'),
                        TextInput::make('tax_id')
                            ->label('DNI / RUC (Tax ID)')
                            ->maxLength(255),
                        Select::make('contact_role')
                            ->label('Rol')
                            ->options([
                                'customer' => 'Cliente',
                                'vendor'   => 'Proveedor',
                                'both'     => 'Ambos',
                            ])
                            ->default('customer')
                            ->required()
                            ->native(false)
                            ->dehydrated(false),

                        // Fila 2
                        TextInput::make('phone')
                            ->label('Teléfono')
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('mobile')
                            ->label('Móvil')
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Correo electrónico')
                            ->email()
                            ->maxLength(255),

                        // Fila 3
                        Select::make('state_id')
                            ->label('Provincia / Estado')
                            ->relationship(
                                name: 'state',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Get $get, Builder $query) => $query->when(
                                    $get('country_id'),
                                    fn (Builder $q, $countryId) => $q->where('country_id', $countryId)
                                ),
                            )
                            ->searchable()
                            ->preload()
                            ->createOptionForm(function (Schema $schema, Get $get) {
                                return $schema
                                    ->components([
                                        TextInput::make('name')
                                            ->label('Nombre')
                                            ->required()
                                            ->maxLength(255),
                                        TextInput::make('code')
                                            ->label('Código')
                                            ->required()
                                            ->unique('states')
                                            ->maxLength(255),
                                        Hidden::make('country_id')
                                            ->default($get('country_id')),
                                    ]);
                            }),
                        TextInput::make('city')
                            ->label('Ciudad')
                            ->maxLength(255),
                        TextInput::make('street1')
                            ->label('Dirección')
                            ->maxLength(255),
                    ])
                    ->columns(['default' => 1, 'sm' => 2, 'md' => 3])
                    ->columnSpanFull(),
            ])
            ->columns(1);
    }

    public static function syncPartnerRole($record, string $role): void
    {
        if (! $record) {
            return;
        }

        $table = $record->getTable();
        $schema = $record->getConnection()->getSchemaBuilder();

        if (! $schema->hasColumn($table, 'customer_rank') || ! $schema->hasColumn($table, 'supplier_rank')) {
            return;
        }

        $record->customer_rank = in_array($role, ['customer', 'both'], true) ? max(1, (int) ($record->customer_rank ?? 0)) : 0;
        $record->supplier_rank = in_array($role, ['vendor', 'both'], true) ? max(1, (int) ($record->supplier_rank ?? 0)) : 0;
        $record->saveQuietly();
    }
}
