<?php

namespace Aureus\SaasManager\Filament\Tenant\Pages;

use Aureus\SaasManager\Filament\Tenant\Schemas\RetailPartnerForm;
use Aureus\SaasManager\Services\SettingsVisibilityService;
use Filament\Schemas\Schema;
use Webkul\Contact\Filament\Resources\PartnerResource\Pages\EditPartner as ContactEditPartner;

class RetailEditPartner extends ContactEditPartner
{
    public function form(Schema $schema): Schema
    {
        if (! SettingsVisibilityService::isRetailEnabled('retail:contacts:form')) {
            return parent::form($schema);
        }

        return RetailPartnerForm::configure($schema);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);

        if (! SettingsVisibilityService::isRetailEnabled('retail:contacts:form')) {
            return $data;
        }

        $isCustomer = ((int) ($this->record->customer_rank ?? 0)) > 0;
        $isVendor = ((int) ($this->record->supplier_rank ?? 0)) > 0;

        $data['contact_role'] = match (true) {
            $isCustomer && $isVendor => 'both',
            $isVendor                => 'vendor',
            default                  => 'customer',
        };

        return $data;
    }

    protected function afterSave(): void
    {
        if (! SettingsVisibilityService::isRetailEnabled('retail:contacts:form')) {
            return;
        }

        $role = $this->data['contact_role'] ?? 'customer';
        RetailPartnerForm::syncPartnerRole($this->record, $role);
    }
}
