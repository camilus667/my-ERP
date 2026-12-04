<?php

namespace Aureus\PosModern\Filament\Resources\PosModernCategoryResource\Pages;

use Aureus\PosModern\Filament\Resources\PosModernCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPosModernCategories extends ListRecords
{
    protected static string $resource = PosModernCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
