<?php

namespace Aureus\PosModern\Filament\Resources\PosModernCategoryResource\Pages;

use Aureus\PosModern\Filament\Resources\PosModernCategoryResource;
use Aureus\PosModern\Models\PosModernCategoryColor;
use Filament\Resources\Pages\CreateRecord;

class CreatePosModernCategory extends CreateRecord
{
    protected static string $resource = PosModernCategoryResource::class;

    protected function afterCreate(): void
    {
        $color = $this->data['pos_color'] ?? null;

        if ($color) {
            PosModernCategoryColor::query()->updateOrCreate(
                ['category_id' => $this->record->id],
                ['color' => $color]
            );
        }
    }
}
