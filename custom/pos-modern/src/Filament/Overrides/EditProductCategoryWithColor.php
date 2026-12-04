<?php

namespace Aureus\PosModern\Filament\Overrides;

use Aureus\PosModern\Models\PosModernCategoryColor;
use Filament\Forms\Components\ColorPicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\EditProductCategory;

class EditProductCategoryWithColor extends EditProductCategory
{
    public function form(Schema $schema): Schema
    {
        $schema = parent::form($schema);

        $components = $schema->getComponents();
        $components[] = Section::make('Color en POS')
            ->schema([
                ColorPicker::make('pos_color')
                    ->label('Color representativo (RGB)')
                    ->rgb()
                    ->helperText('Este color se aplicará al chip de esta categoría en el POS Moderno con contraste automático.')
                    ->dehydrated(false),
            ]);

        return $schema->components($components);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);

        $data['pos_color'] = PosModernCategoryColor::query()
            ->where('category_id', $this->record->id)
            ->value('color');

        return $data;
    }

    protected function afterSave(): void
    {
        if (method_exists(get_parent_class($this), 'afterSave')) {
            parent::afterSave();
        }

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
}
