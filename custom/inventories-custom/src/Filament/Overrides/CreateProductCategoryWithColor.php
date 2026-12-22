<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\PosModern\Models\PosModernCategoryColor;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\CreateProductCategory;

class CreateProductCategoryWithColor extends CreateProductCategory
{
    use ConfiguresProductCategoryForm;

    public function getTitle(): string
    {
        return 'Nueva categoría';
    }

    public function form(Schema $schema): Schema
    {
        return $this->applyCompactCategoryForm(parent::form($schema));
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createTop')
                ->label('Crear')
                ->icon('heroicon-o-check')
                ->color('primary')
                ->action('create'),
            Action::make('cancelTop')
                ->label('Cancelar')
                ->color('gray')
                ->url(fn (): string => static::getResource()::getUrl('index')),
        ];
    }

    protected function afterCreate(): void
    {
        if (method_exists(get_parent_class($this), 'afterCreate')) {
            parent::afterCreate();
        }

        $color = $this->data['pos_color'] ?? null;
        if ($color) {
            PosModernCategoryColor::query()->updateOrCreate(
                ['category_id' => $this->record->id],
                ['color' => $color]
            );
        }
    }
}
