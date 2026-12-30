<?php

namespace Aureus\PosModern\Filament\Overrides;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\ViewCustomer;

class PosViewCustomerClean extends ViewCustomer
{
    public function getSubNavigation(): array
    {
        $cluster = static::getCluster();
        if (filled($cluster)) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return parent::getSubNavigation();
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del cliente')
                ->compact()
                ->columns(['default' => 1, 'sm' => 2, 'md' => 3])
                ->schema([
                    TextEntry::make('name')
                        ->label('Nombre completo')
                        ->weight('bold'),

                    TextEntry::make('sub_type')
                        ->label('Tipo')
                        ->badge()
                        ->formatStateUsing(fn ($state): string => (is_object($state) && isset($state->value) ? $state->value : (string) $state) === 'company' ? 'Empresa' : 'Persona')
                        ->color(fn ($state): string => (is_object($state) && isset($state->value) ? $state->value : (string) $state) === 'company' ? 'info' : 'gray'),

                    TextEntry::make('tax_id')
                        ->label('DNI / RUC')
                        ->placeholder('—'),

                    TextEntry::make('mobile')
                        ->label('Teléfono / WhatsApp')
                        ->state(fn ($record): ?string => $record->mobile ?: $record->phone)
                        ->placeholder('—'),

                    TextEntry::make('email')
                        ->label('Correo')
                        ->placeholder('—'),

                    TextEntry::make('street1')
                        ->label('Dirección')
                        ->placeholder('—'),
                ]),
        ]);
    }
}
