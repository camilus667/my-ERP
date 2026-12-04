<?php

namespace Aureus\SaasManager\Filament\Tenant\Pages;

use Aureus\SaasManager\Filament\Tenant\Schemas\RetailPartnerForm;
use Aureus\SaasManager\Services\SettingsVisibilityService;
use Filament\Schemas\Schema;
use Webkul\Contact\Filament\Resources\PartnerResource\Pages\CreatePartner as ContactCreatePartner;

class RetailCreatePartner extends ContactCreatePartner
{
    public function form(Schema $schema): Schema
    {
        if (! SettingsVisibilityService::isRetailEnabled('retail:contacts:form')) {
            return parent::form($schema);
        }

        return RetailPartnerForm::configure($schema);
    }

    protected function afterCreate(): void
    {
        if (! SettingsVisibilityService::isRetailEnabled('retail:contacts:form')) {
            return;
        }

        $role = $this->data['contact_role'] ?? 'customer';
        RetailPartnerForm::syncPartnerRole($this->record, $role);
    }
}
