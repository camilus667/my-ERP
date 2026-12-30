<?php

namespace Aureus\PosModern\Filament\Overrides;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

trait SimplifiesCustomerForm
{
    protected function buildSimpleCustomerSchema(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del cliente')
                ->compact()
                ->extraAttributes(['class' => 'pos-discount-row-section'])
                ->schema([
                    ToggleButtons::make('sub_type')
                        ->label('Tipo')
                        ->options([
                            'individual' => 'Persona',
                            'company'    => 'Empresa',
                        ])
                        ->inline()
                        ->default('individual')
                        ->required()
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-unit']),

                    TextInput::make('name')
                        ->label('Nombre completo')
                        ->placeholder('Ej. Ana Gómez')
                        ->required()
                        ->maxLength(255)
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-name']),

                    TextInput::make('tax_id')
                        ->label('DNI / RUC')
                        ->placeholder('Opcional')
                        ->maxLength(64)
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-amount']),

                    TextInput::make('mobile')
                        ->label('Teléfono / WhatsApp')
                        ->tel()
                        ->placeholder('Opcional')
                        ->maxLength(64)
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-scope']),

                    TextInput::make('email')
                        ->label('Correo')
                        ->email()
                        ->placeholder('Opcional')
                        ->maxLength(255)
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-scope']),

                    TextInput::make('street1')
                        ->label('Dirección')
                        ->placeholder('Opcional')
                        ->maxLength(255)
                        ->extraFieldWrapperAttributes(['class' => 'pos-disc-name']),
                ]),
        ]);
    }

    protected function applyDefaultCustomerFields(array $data, bool $isCreate = false): array
    {
        $user = Auth::user();
        $data['sub_type'] = $data['sub_type'] ?? 'individual';
        if (empty($data['phone']) && ! empty($data['mobile'])) {
            $data['phone'] = $data['mobile'];
        }
        if ($isCreate) {
            $data['company_id'] = $data['company_id'] ?? $user?->default_company_id;
            $data['creator_id'] = $data['creator_id'] ?? $user?->id;
            $data['customer_rank'] = $data['customer_rank'] ?? 1;
        }

        return $data;
    }
}
