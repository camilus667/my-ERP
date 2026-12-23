<?php

namespace Aureus\SaasManager\Filament\Resources;

use Aureus\SaasManager\Filament\Resources\TenantResource\Pages;
use Aureus\SaasManager\Http\Controllers\ImpersonationController;
use Aureus\SaasManager\Models\Tenant;
use Aureus\SaasManager\Services\ChartOfAccountsTranslator;
use Aureus\SaasManager\Services\DefaultRolesService;
use Aureus\SaasManager\Services\GeoDataService;
use Aureus\SaasManager\Services\TenantProvisioner;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Empresas';

    protected static ?string $modelLabel = 'empresa';

    protected static ?string $pluralModelLabel = 'empresas';

    public static function form(Schema $schema): Schema
    {
        $templates = collect(config('saas.templates', []))
            ->mapWithKeys(fn ($tpl, $key) => [$key => $tpl['label'] ?? $key])
            ->toArray();

        return $schema->components([
            TextInput::make('name')
                ->label('Nombre de la empresa')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, callable $set, ?Tenant $record): void {
                    if (! $record && $state) {
                        $slug = Str::slug($state);
                        $set('slug', $slug);
                        $set('db_name', config('saas.db_prefix', 'aureus_tenant_') . str_replace('-', '_', $slug));
                    }
                }),
            TextInput::make('slug')->label('Slug')->required()->unique(ignoreRecord: true),
            TextInput::make('domain')->label('Dominio personalizado (opcional)')->unique(ignoreRecord: true),
            TextInput::make('db_name')->label('Base de datos')->required()->unique(ignoreRecord: true),
            Select::make('template')->label('Plantilla')->options($templates)->default('blank'),
            Select::make('plan_id')->label('Plan')->relationship('plan', 'name'),
            Select::make('status')->label('Estado')->options([
                'active' => 'Activa',
                'suspended' => 'Suspendida',
            ])->default('active'),
            TextInput::make('admin_email')->label('Correo del Administrador')->email()->required(),
            TextInput::make('admin_password')
                ->label('Contraseña inicial')
                ->password()
                ->revealable()
                ->default('admin123')
                ->visibleOn('create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Empresa')->searchable()->sortable(),
                TextColumn::make('slug')->label('Slug')->alignment(Alignment::Center),
                TextColumn::make('admin_email')->label('Admin')->searchable(),
                TextColumn::make('status')->label('Estado')->badge()->alignment(Alignment::Center),
            ])
            ->recordActions([
                Action::make('impersonate')
                    ->label('Entrar')
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->url(fn (Tenant $record) => '/saas/impersonate?token=' . ImpersonationController::generateToken($record))
                    ->openUrlInNewTab(),
                EditAction::make(),
                ActionGroup::make([
                    Action::make('product_settings')
                        ->label('Config. Productos')
                        ->icon('heroicon-o-cube')
                        ->color('info')
                        ->modalHeading(fn (Tenant $record) => "Configuración técnica de Productos — {$record->name}")
                        ->modalDescription('Edita estas opciones técnicas directamente en la base de datos de la empresa sin mostrarlas en su menú.')
                        ->fillForm(fn (Tenant $record): array => self::readTenantProductSettings($record))
                        ->form([
                            Toggle::make('enable_variants')
                                ->label('Variantes de producto')
                                ->helperText('Permitir que los productos tengan múltiples variantes (talla, color, etc.).'),
                            Toggle::make('enable_uom')
                                ->label('Unidades de medida (UoM)')
                                ->helperText('Permitir configurar distintas unidades de medida.'),
                            Toggle::make('enable_packagings')
                                ->label('Empaquetados / Cajas')
                                ->helperText('Permitir múltiples empaquetados por producto.'),
                            Toggle::make('enable_price_lists')
                                ->label('Listas de precios')
                                ->helperText('Permitir listas de precios por volumen o cliente.'),
                            Toggle::make('enable_deliver_content_by_email')
                                ->label('Entregar contenido por correo (Ventas)')
                                ->helperText('Enviar contenido digital por correo al confirmar pedido.'),
                        ])
                        ->action(function (Tenant $record, array $data): void {
                            self::writeTenantProductSettings($record, $data);

                            Notification::make()
                                ->title('Configuración de productos actualizada')
                                ->body("Se guardaron los ajustes técnicos en '{$record->name}'.")
                                ->success()
                                ->send();
                        }),
                    Action::make('settings_visibility')
                        ->label('Ajustes visibles')
                        ->icon('heroicon-o-adjustments-horizontal')
                        ->url(fn (Tenant $record) => '/super-admin/settings-visibility?tenant_id=' . $record->id),
                    Action::make('save_as_template')
                        ->label('Usar como Plantilla')
                        ->icon('heroicon-o-document-duplicate')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Convertir empresa en plantilla')
                        ->modalDescription('Se clonará la base de datos y configuración actual de esta empresa para usarla como base al crear nuevas empresas.')
                        ->form([
                            Select::make('template_key')
                                ->label('Plantilla a actualizar')
                                ->options(
                                    collect(config('saas.templates', []))
                                        ->mapWithKeys(fn ($tpl, $key) => [$key => $tpl['label'] ?? $key])
                                        ->toArray()
                                )
                                ->default('blank')
                                ->required(),
                        ])
                        ->action(function (Tenant $record, array $data): void {
                            $targetDb = app(TenantProvisioner::class)->saveAsTemplate(
                                $record,
                                $data['template_key'] ?? 'blank'
                            );

                            Notification::make()
                                ->title('Plantilla actualizada')
                                ->body("La empresa '{$record->name}' se guardó en '{$targetDb}'.")
                                ->success()
                                ->send();
                        }),
                    Action::make('translate_accounts')
                        ->label('Cuentas (ES)')
                        ->icon('heroicon-o-language')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading(fn (Tenant $record) => "Traducir plan contable al español — {$record->name}")
                        ->modalDescription('Renombra las cuentas contables estándar (121000, 101501, 442000, 443000, etc.) a español manteniendo intactos sus códigos y tipos.')
                        ->action(function (Tenant $record): void {
                            app(TenantProvisioner::class)->configureTenantConnection($record->db_name);
                            $count = ChartOfAccountsTranslator::translateConnection('tenant');

                            Notification::make()
                                ->title('Plan contable traducido')
                                ->body("Se actualizaron {$count} cuentas en '{$record->name}'.")
                                ->success()
                                ->send();
                        }),
                    Action::make('sync_spanish_roles')
                        ->label('Roles (ES)')
                        ->icon('heroicon-o-shield-check')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading(fn (Tenant $record) => "Crear/actualizar 4 roles en español — {$record->name}")
                        ->modalDescription('Crea o actualiza los 4 roles simples para retail: Administrador, Cajero / Vendedor, Encargado de Inventario y Compras y Facturación.')
                        ->action(function (Tenant $record): void {
                            app(TenantProvisioner::class)->configureTenantConnection($record->db_name);
                            $count = DefaultRolesService::syncRolesOnConnection('tenant');

                            Notification::make()
                                ->title('Roles en español actualizados')
                                ->body("Se sincronizaron {$count} roles en '{$record->name}'.")
                                ->success()
                                ->send();
                        }),
                    Action::make('sync_geo_data')
                        ->label('Países/Estados')
                        ->icon('heroicon-o-globe-americas')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading(fn (Tenant $record) => "Actualizar Países y Estados (LATAM, Brasil, España) — {$record->name}")
                        ->modalDescription('Elimina países duplicados y carga todos los estados/departamentos/provincias reales de LATAM, Brasil y España.')
                        ->action(function (Tenant $record): void {
                            app(TenantProvisioner::class)->configureTenantConnection($record->db_name);
                            $res = GeoDataService::syncOnConnection('tenant');

                            Notification::make()
                                ->title('Países y estados actualizados')
                                ->body("Países dup. eliminados: {$res['deduped_countries']} | Estados dup. eliminados: {$res['deduped_states']} | Estados agregados: {$res['states_added']} en '{$record->name}'.")
                                ->success()
                                ->send();
                        }),
                ])
                    ->label('Más')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->size('sm')
                    ->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
        ];
    }

    protected static function readTenantProductSettings(Tenant $tenant): array
    {
        try {
            app(TenantProvisioner::class)->configureTenantConnection($tenant->db_name);
            $rows = DB::connection('tenant')
                ->table('settings')
                ->whereIn('group', ['products_product', 'purchases_product', 'sales_product'])
                ->get(['group', 'name', 'payload']);

            $map = [];
            foreach ($rows as $row) {
                $map["{$row->group}.{$row->name}"] = (bool) json_decode((string) $row->payload, true);
            }

            return [
                'enable_variants' => $map['products_product.enable_variants'] ?? ($map['purchases_product.enable_variants'] ?? false),
                'enable_uom' => $map['products_product.enable_uom'] ?? ($map['purchases_product.enable_uom'] ?? false),
                'enable_packagings' => $map['products_product.enable_packagings'] ?? ($map['purchases_product.enable_packagings'] ?? false),
                'enable_price_lists' => $map['products_product.enable_price_lists'] ?? false,
                'enable_deliver_content_by_email' => $map['sales_product.enable_deliver_content_by_email'] ?? false,
            ];
        } catch (\Throwable) {
            return [
                'enable_variants' => false,
                'enable_uom' => false,
                'enable_packagings' => false,
                'enable_price_lists' => false,
                'enable_deliver_content_by_email' => false,
            ];
        }
    }

    protected static function writeTenantProductSettings(Tenant $tenant, array $data): void
    {
        app(TenantProvisioner::class)->configureTenantConnection($tenant->db_name);
        $conn = DB::connection('tenant');

        $updates = [
            ['products_product', 'enable_variants', (bool) ($data['enable_variants'] ?? false)],
            ['purchases_product', 'enable_variants', (bool) ($data['enable_variants'] ?? false)],
            ['products_product', 'enable_uom', (bool) ($data['enable_uom'] ?? false)],
            ['purchases_product', 'enable_uom', (bool) ($data['enable_uom'] ?? false)],
            ['products_product', 'enable_packagings', (bool) ($data['enable_packagings'] ?? false)],
            ['purchases_product', 'enable_packagings', (bool) ($data['enable_packagings'] ?? false)],
            ['products_product', 'enable_price_lists', (bool) ($data['enable_price_lists'] ?? false)],
            ['sales_product', 'enable_deliver_content_by_email', (bool) ($data['enable_deliver_content_by_email'] ?? false)],
        ];

        foreach ($updates as [$group, $name, $value]) {
            $payload = json_encode($value);
            $exists = $conn->table('settings')
                ->where('group', $group)
                ->where('name', $name)
                ->exists();

            if ($exists) {
                $conn->table('settings')
                    ->where('group', $group)
                    ->where('name', $name)
                    ->update(['payload' => $payload, 'updated_at' => now()]);
            } else {
                $conn->table('settings')->insert([
                    'group' => $group,
                    'name' => $name,
                    'locked' => false,
                    'payload' => $payload,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
