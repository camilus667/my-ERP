<?php

namespace Aureus\SaasManager\Filament\Resources\TenantResource\Pages;

use Aureus\SaasManager\Filament\Resources\TenantResource;
use Aureus\SaasManager\Services\TenantProvisioner;
use Filament\Resources\Pages\CreateRecord;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected string $adminPassword = '';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->adminPassword = $data['admin_password'] ?? 'admin123';
        unset($data['admin_password']);

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->record) {
            app(TenantProvisioner::class)->provision($this->record, $this->adminPassword);
        }
    }
}
