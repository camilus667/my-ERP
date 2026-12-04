<?php

namespace Aureus\PosModern\Filament\Resources\PosModernDiscountResource\Pages;

use Aureus\PosModern\Filament\Resources\PosModernDiscountResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPosModernDiscount extends EditRecord
{
    protected static string $resource = PosModernDiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
