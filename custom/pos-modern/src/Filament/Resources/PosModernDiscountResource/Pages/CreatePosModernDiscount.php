<?php

namespace Aureus\PosModern\Filament\Resources\PosModernDiscountResource\Pages;

use Aureus\PosModern\Filament\Resources\PosModernDiscountResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePosModernDiscount extends CreateRecord
{
    protected static string $resource = PosModernDiscountResource::class;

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
}
