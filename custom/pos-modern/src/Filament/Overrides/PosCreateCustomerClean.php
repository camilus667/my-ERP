<?php

namespace Aureus\PosModern\Filament\Overrides;

use Filament\Schemas\Schema;
use Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\CreateCustomer;

class PosCreateCustomerClean extends CreateCustomer
{
    use SimplifiesCustomerForm;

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
            $this->getCreateFormAction()->formId('form'),
            $this->getCancelFormAction(),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    public function form(Schema $schema): Schema
    {
        return $this->buildSimpleCustomerSchema($schema);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return parent::mutateFormDataBeforeCreate($this->applyDefaultCustomerFields($data, isCreate: true));
    }
}
