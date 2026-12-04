<?php

namespace Aureus\PosModern\Filament\Resources\PosModernDiscountResource\Pages;

use Aureus\PosModern\Filament\Resources\PosModernDiscountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPosModernDiscounts extends ListRecords
{
    protected static string $resource = PosModernDiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
