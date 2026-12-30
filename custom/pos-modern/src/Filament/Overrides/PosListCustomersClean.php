<?php

namespace Aureus\PosModern\Filament\Overrides;

use Aureus\ContactsCustom\Filament\Pages\RetailListPartners;
use Aureus\SaasManager\Services\SettingsVisibilityService;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\ListCustomers as PosListCustomers;
use Webkul\TableViews\Filament\Components\PresetView;

class PosListCustomersClean extends PosListCustomers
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
        return app(RetailListPartners::class)->table($table);
    }
}
