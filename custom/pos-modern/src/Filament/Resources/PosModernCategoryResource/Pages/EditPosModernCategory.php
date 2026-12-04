<?php

namespace Aureus\PosModern\Filament\Resources\PosModernCategoryResource\Pages;

use Aureus\PosModern\Filament\Resources\PosModernCategoryResource;
use Aureus\PosModern\Models\PosModernCategoryColor;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPosModernCategory extends EditRecord
{
    protected static string $resource = PosModernCategoryResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['pos_color'] = PosModernCategoryColor::query()
            ->where('category_id', $this->record->id)
            ->value('color');

        return $data;
    }

    protected function afterSave(): void
    {
        $color = $this->data['pos_color'] ?? null;

        if ($color) {
            PosModernCategoryColor::query()->updateOrCreate(
                ['category_id' => $this->record->id],
                ['color' => $color]
            );
        } else {
            PosModernCategoryColor::query()
                ->where('category_id', $this->record->id)
                ->delete();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
