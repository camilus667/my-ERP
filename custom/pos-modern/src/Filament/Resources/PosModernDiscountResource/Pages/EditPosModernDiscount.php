<?php

namespace Aureus\PosModern\Filament\Resources\PosModernDiscountResource\Pages;

use Aureus\PosModern\Filament\Resources\PosModernDiscountResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPosModernDiscount extends EditRecord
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
            $this->getSaveFormAction()->formId('form'),
            $this->getCancelFormAction(),
            DeleteAction::make(),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }
}
