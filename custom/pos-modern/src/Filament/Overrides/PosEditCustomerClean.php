<?php

namespace Aureus\PosModern\Filament\Overrides;

use Filament\Actions\DeleteAction;
use Filament\Schemas\Schema;
use Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\EditCustomer;

class PosEditCustomerClean extends EditCustomer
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
        return $this->buildSimpleCustomerSchema($schema);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return parent::mutateFormDataBeforeSave($this->applyDefaultCustomerFields($data, isCreate: false));
    }
}
