<?php

namespace Aureus\SaasManager\Filament\Widgets;

use Aureus\SaasManager\Models\Plan;
use Aureus\SaasManager\Models\Tenant;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SaasOverviewWidget extends BaseWidget
{
    protected static ?int $sort = -10;

    protected function getStats(): array
    {
        return [
            Stat::make('Empresas totales', Tenant::count()),
            Stat::make('Empresas activas', Tenant::where('status', 'active')->count()),
            Stat::make('Planes activos', Plan::where('is_active', true)->count()),
        ];
    }
}
