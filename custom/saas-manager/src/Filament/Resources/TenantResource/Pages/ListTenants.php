<?php

namespace Aureus\SaasManager\Filament\Resources\TenantResource\Pages;

use Aureus\SaasManager\Filament\Resources\TenantResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTenants extends ListRecords
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
