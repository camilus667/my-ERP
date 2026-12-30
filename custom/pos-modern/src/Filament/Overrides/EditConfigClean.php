<?php

namespace Aureus\PosModern\Filament\Overrides;

use Aureus\PosModern\Models\PosModernSetting;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema as DbSchema;
use Webkul\Partner\Models\Partner;
use Webkul\PointOfSale\Filament\Admin\Clusters\Configurations\Resources\ConfigResource\Pages\EditConfig;
use Webkul\PointOfSale\Models\PaymentMethod;

class EditConfigClean extends EditConfig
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
            $this->getSaveFormAction()->formId('form'),
            $this->getCancelFormAction(),
            DeleteAction::make(),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Caja y Ticket')
                ->description('Logo, nombre, RUC/NIT, dirección y teléfono del ticket se cargan desde Mi Empresa.')
                ->compact()
                ->columns(['default' => 1, 'md' => 12])
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(['default' => 1, 'md' => 4]),

                    TextInput::make('code')
                        ->label('Código')
                        ->required()
                        ->maxLength(16)
                        ->columnSpan(['default' => 1, 'md' => 2]),

                    Select::make('pm_assigned_user_id')
                        ->label('Vendedor asignado')
                        ->options(fn (): array => DbSchema::hasTable('users')
                            ? DB::table('users')->orderBy('name')->pluck('name', 'id')->all()
                            : [])
                        ->native(true)
                        ->placeholder('Sin asignar')
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 3]),

                    Select::make('pm_seller_default_category_id')
                        ->label('Categoría inicial')
                        ->options(fn (): array => DbSchema::hasTable('products_categories')
                            ? DB::table('products_categories')->whereNotNull('parent_id')->orderBy('name')->pluck('name', 'id')->all()
                            : [])
                        ->native(true)
                        ->placeholder('Todas')
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 3]),

                    Select::make('paymentMethods')
                        ->label('Métodos de pago')
                        ->relationship('paymentMethods', 'name')
                        ->multiple()
                        ->preload()
                        ->native(false)
                        ->columnSpan(['default' => 1, 'md' => 3]),

                    ToggleButtons::make('pm_receipt_format')
                        ->label('Formato recibo')
                        ->options([
                            '80mm' => '80mm',
                            '58mm' => '58mm',
                            'A4'   => 'A4',
                        ])
                        ->inline()
                        ->default('80mm')
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 3]),

                    TextInput::make('pm_receipt_footer_message')
                        ->label('Mensaje de pie de página')
                        ->placeholder('¡Gracias por su compra!')
                        ->maxLength(255)
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 6]),
                ]),

            Section::make('Ventas, Stock y Permisos')
                ->compact()
                ->columns(['default' => 2, 'md' => 12])
                ->schema([
                    Select::make('pm_default_customer_id')
                        ->label('Cliente por defecto')
                        ->options(fn (): array => Partner::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->native(true)
                        ->placeholder('Cliente Sin Nombre')
                        ->dehydrated(true)
                        ->columnSpan(['default' => 2, 'md' => 4]),

                    Select::make('pm_default_payment_method_id')
                        ->label('Método de pago por defecto')
                        ->options(fn (): array => PaymentMethod::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->native(true)
                        ->placeholder('Sin definir')
                        ->dehydrated(true)
                        ->columnSpan(['default' => 2, 'md' => 3]),

                    TextInput::make('pm_low_stock_threshold')
                        ->label('Stock bajo (≤)')
                        ->numeric()
                        ->minValue(0)
                        ->default(5)
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 2]),

                    TextInput::make('pm_new_supervisor_pin')
                        ->label('PIN supervisor')
                        ->password()
                        ->revealable()
                        ->placeholder('Opcional')
                        ->maxLength(20)
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 3]),

                    Toggle::make('pm_ghost_out_of_stock')
                        ->label('Stock 0 fantasma')
                        ->default(true)
                        ->inline(false)
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 2]),

                    Toggle::make('pm_require_opening_cash')
                        ->label('Pedir apertura')
                        ->default(true)
                        ->inline(false)
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 2]),

                    Toggle::make('pm_require_closing_cash')
                        ->label('Pedir cierre')
                        ->default(true)
                        ->inline(false)
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 2]),

                    Toggle::make('pm_allow_manual_discount')
                        ->label('Desc. manual')
                        ->default(true)
                        ->inline(false)
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 2]),

                    Toggle::make('pm_require_pin_for_manual_discount')
                        ->label('PIN desc. manual')
                        ->default(false)
                        ->inline(false)
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 2]),

                    Toggle::make('pm_require_admin_for_refunds')
                        ->label('Aprob. devol.')
                        ->default(true)
                        ->inline(false)
                        ->dehydrated(true)
                        ->columnSpan(['default' => 1, 'md' => 2]),
                ]),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);
        $s = PosModernSetting::forConfig($this->record);

        $data['pm_receipt_format'] = $s->receipt_format ?: '80mm';
        $data['pm_receipt_footer_message'] = $s->receipt_footer_message ?: '¡Gracias por su compra!';
        $data['pm_default_customer_id'] = $s->default_customer_id;
        $data['pm_default_payment_method_id'] = $s->default_payment_method_id;
        $data['pm_low_stock_threshold'] = $s->low_stock_threshold ?? 5;
        $data['pm_ghost_out_of_stock'] = (bool) ($s->ghost_out_of_stock ?? true);
        $data['pm_require_opening_cash'] = (bool) ($s->require_opening_cash ?? true);
        $data['pm_require_closing_cash'] = (bool) ($s->require_closing_cash ?? true);
        $data['pm_allow_manual_discount'] = (bool) ($s->allow_manual_discount ?? true);
        $data['pm_require_pin_for_manual_discount'] = (bool) ($s->require_pin_for_manual_discount ?? false);
        $data['pm_require_admin_for_refunds'] = (bool) ($s->require_admin_for_refunds ?? true);
        $data['pm_new_supervisor_pin'] = '';

        $assignedUser = (DbSchema::hasTable('users') && DbSchema::hasColumn('users', 'pos_default_config_id'))
            ? DB::table('users')->where('pos_default_config_id', $this->record->id)->first(['id', 'pos_default_category_id'])
            : null;
        $data['pm_assigned_user_id'] = $assignedUser?->id;
        $data['pm_seller_default_category_id'] = $assignedUser?->pos_default_category_id;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $s = PosModernSetting::forConfig($this->record);

        $updates = [
            'receipt_format'                  => $data['pm_receipt_format'] ?? '80mm',
            'receipt_footer_message'          => $data['pm_receipt_footer_message'] ?? '¡Gracias por su compra!',
            'default_customer_id'             => $data['pm_default_customer_id'] ?: null,
            'default_payment_method_id'       => $data['pm_default_payment_method_id'] ?: null,
            'low_stock_threshold'             => (int) ($data['pm_low_stock_threshold'] ?? 5),
            'ghost_out_of_stock'              => (bool) ($data['pm_ghost_out_of_stock'] ?? true),
            'require_opening_cash'            => (bool) ($data['pm_require_opening_cash'] ?? true),
            'require_closing_cash'            => (bool) ($data['pm_require_closing_cash'] ?? true),
            'allow_manual_discount'           => (bool) ($data['pm_allow_manual_discount'] ?? true),
            'require_pin_for_manual_discount' => (bool) ($data['pm_require_pin_for_manual_discount'] ?? false),
            'require_admin_for_refunds'       => (bool) ($data['pm_require_admin_for_refunds'] ?? true),
        ];

        if (! empty($data['pm_new_supervisor_pin'])) {
            $updates['supervisor_pin_hash'] = Hash::make((string) $data['pm_new_supervisor_pin']);
        }

        $s->update($updates);

        if (DbSchema::hasTable('users') && DbSchema::hasColumn('users', 'pos_default_config_id')) {
            $newUserId = ! empty($data['pm_assigned_user_id']) ? (int) $data['pm_assigned_user_id'] : null;
            $newCatId = ! empty($data['pm_seller_default_category_id']) ? (int) $data['pm_seller_default_category_id'] : null;

            // Unlink previous user(s) from this register if changed
            DB::table('users')
                ->where('pos_default_config_id', $this->record->id)
                ->when($newUserId, fn ($q) => $q->where('id', '!=', $newUserId))
                ->update(['pos_default_config_id' => null]);

            if ($newUserId) {
                $userUpdates = ['pos_default_config_id' => $this->record->id];
                if (DbSchema::hasColumn('users', 'pos_default_category_id')) {
                    $userUpdates['pos_default_category_id'] = $newCatId;
                }
                DB::table('users')->where('id', $newUserId)->update($userUpdates);
            }
        }

        foreach (array_keys($data) as $key) {
            if (str_starts_with($key, 'pm_')) {
                unset($data[$key]);
            }
        }

        if (! empty($data['code']) && ! empty($this->record?->code) && $data['code'] !== $this->record->code) {
            $oldPrefix = $this->record->code . '/';
            $newPrefix = $data['code'] . '/';
            $cfgId = $this->record->id;
            $oldLen = strlen($oldPrefix) + 1;

            \Illuminate\Support\Facades\DB::table('pos_sessions')
                ->where('config_id', $cfgId)
                ->where('name', 'like', $oldPrefix . '%')
                ->update(['name' => \Illuminate\Support\Facades\DB::raw("'" . str_replace("'", "''", $newPrefix) . "' || SUBSTRING(name FROM {$oldLen})")]);

            \Illuminate\Support\Facades\DB::table('pos_orders')
                ->where('config_id', $cfgId)
                ->where('name', 'like', $oldPrefix . '%')
                ->update(['name' => \Illuminate\Support\Facades\DB::raw("'" . str_replace("'", "''", $newPrefix) . "' || SUBSTRING(name FROM {$oldLen})")]);
        }

        return parent::mutateFormDataBeforeSave($data);
    }
}
