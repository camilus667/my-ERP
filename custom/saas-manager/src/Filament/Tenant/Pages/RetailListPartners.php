<?php

namespace Aureus\SaasManager\Filament\Tenant\Pages;

use Aureus\SaasManager\Services\SettingsVisibilityService;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\AvatarProviders\UiAvatarsProvider;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Webkul\Contact\Filament\Resources\PartnerResource\Pages\ListPartners as ContactListPartners;
use Webkul\Partner\Models\Partner;
use Webkul\TableViews\Filament\Components\PresetView;

class RetailListPartners extends ContactListPartners
{
    public function getPresetTableViews(): array
    {
        if (! SettingsVisibilityService::isRetailEnabled('retail:contacts:tabs')) {
            return parent::getPresetTableViews();
        }

        return [
            'customers' => PresetView::make('Clientes')
                ->icon('heroicon-s-shopping-bag')
                ->favorite()
                ->modifyQueryUsing(fn (Builder $query) => $query->where('customer_rank', '>', 0)),

            'vendors' => PresetView::make('Proveedores')
                ->icon('heroicon-s-truck')
                ->favorite()
                ->modifyQueryUsing(fn (Builder $query) => $query->where('supplier_rank', '>', 0)),

            'archived' => PresetView::make('Archivados')
                ->icon('heroicon-s-archive-box')
                ->favorite()
                ->modifyQueryUsing(fn (Builder $query) => $query->onlyTrashed()),
        ];
    }

    public function table(Table $table): Table
    {
        $useCards = SettingsVisibilityService::isRetailEnabled('retail:contacts:cards');
        $hideColsBtn = SettingsVisibilityService::isRetailEnabled('retail:contacts:hide-columns-btn');
        $useAlphaSort = SettingsVisibilityService::isRetailEnabled('retail:contacts:alpha-sort');

        if (! $useCards && ! $hideColsBtn && ! $useAlphaSort) {
            return parent::table($table);
        }

        $configured = parent::table($table);

        if ($useCards) {
            $configured = $configured
                ->extraAttributes(['class' => 'saas-retail-contact-cards'])
                ->columns([
                    Split::make([
                        ImageColumn::make('avatar')
                            ->circular()
                            ->imageSize(44)
                            ->defaultImageUrl(fn (Partner $record): string => (new UiAvatarsProvider)->get($record))
                            ->toggleable(false)
                            ->grow(false),

                        Stack::make([
                            TextColumn::make('name')
                                ->label('Nombre')
                                ->weight(FontWeight::SemiBold)
                                ->size(TextSize::Medium)
                                ->searchable()
                                ->sortable()
                                ->lineClamp(1)
                                ->toggleable(false)
                                ->extraAttributes(['class' => 'pe-7']),

                            TextColumn::make('role_badge')
                                ->badge()
                                ->size(TextSize::ExtraSmall)
                                ->toggleable(false)
                                ->state(function (Partner $record): string {
                                    $isCustomer = ((int) ($record->customer_rank ?? 0)) > 0;
                                    $isVendor = ((int) ($record->supplier_rank ?? 0)) > 0;

                                    return match (true) {
                                        $isCustomer && $isVendor => 'Cliente · Proveedor',
                                        $isVendor                => 'Proveedor',
                                        $isCustomer              => 'Cliente',
                                        default                  => 'Contacto',
                                    };
                                })
                                ->color(fn (string $state): string => match ($state) {
                                    'Proveedor'           => 'warning',
                                    'Cliente · Proveedor' => 'info',
                                    'Cliente'             => 'success',
                                    default               => 'gray',
                                }),

                            TextColumn::make('email')
                                ->label('Correo')
                                ->icon('heroicon-o-envelope')
                                ->color('gray')
                                ->size(TextSize::ExtraSmall)
                                ->searchable()
                                ->lineClamp(1)
                                ->toggleable(false)
                                ->visible(fn (?Partner $record): bool => filled($record?->email)),

                            TextColumn::make('phone')
                                ->label('Teléfono')
                                ->icon('heroicon-o-phone')
                                ->color('gray')
                                ->size(TextSize::ExtraSmall)
                                ->searchable()
                                ->limit(25)
                                ->toggleable(false)
                                ->visible(fn (?Partner $record): bool => filled($record?->phone)),
                        ])->space(1),
                    ]),
                ])
                ->contentGrid([
                    'default' => 1,
                    'sm'      => 2,
                    'lg'      => 3,
                    'xl'      => 4,
                ])
                ->groups([])
                ->selectable(false)
                ->recordActions([
                    ActionGroup::make([
                        ViewAction::make()
                            ->hidden(fn ($record) => $record->trashed()),
                        EditAction::make()
                            ->hidden(fn ($record) => $record->trashed())
                            ->successNotification(
                                Notification::make()
                                    ->success()
                                    ->title(__('partners::filament/resources/partner.table.actions.edit.notification.title'))
                                    ->body(__('partners::filament/resources/partner.table.actions.edit.notification.body')),
                            ),
                        RestoreAction::make()
                            ->successNotification(
                                Notification::make()
                                    ->success()
                                    ->title(__('partners::filament/resources/partner.table.actions.restore.notification.title'))
                                    ->body(__('partners::filament/resources/partner.table.actions.restore.notification.body')),
                            ),
                        DeleteAction::make()
                            ->successNotification(
                                Notification::make()
                                    ->success()
                                    ->title(__('partners::filament/resources/partner.table.actions.delete.notification.title'))
                                    ->body(__('partners::filament/resources/partner.table.actions.delete.notification.body')),
                            ),
                        ForceDeleteAction::make()
                            ->action(function (ForceDeleteAction $action, Partner $record) {
                                try {
                                    $record->forceDelete();
                                } catch (QueryException $e) {
                                    Notification::make()
                                        ->danger()
                                        ->title(__('partners::filament/resources/partner.table.actions.force-delete.notification.error.title'))
                                        ->body(__('partners::filament/resources/partner.table.actions.force-delete.notification.error.body'))
                                        ->send();
                                    $action->cancel();
                                }
                            })
                            ->successNotification(
                                Notification::make()
                                    ->success()
                                    ->title(__('partners::filament/resources/partner.table.actions.force-delete.notification.success.title'))
                                    ->body(__('partners::filament/resources/partner.table.actions.force-delete.notification.success.body')),
                            ),
                    ])
                        ->icon('heroicon-m-ellipsis-vertical')
                        ->color('gray'),
                ])
                ->paginationPageOptions([12, 24, 48])
                ->defaultPaginationPageOption(12);
        }

        if ($hideColsBtn) {
            $configured = $configured->columnManager(false);
        }

        $configured = $configured->toolbarActions([]);

        if ($useAlphaSort) {
            $configured = $configured->defaultSort('name', 'asc');
        }

        return $configured;
    }
}
