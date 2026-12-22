<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\PosModern\Models\PosModernCategoryColor;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\EditProductCategory;

class EditProductCategoryWithColor extends EditProductCategory
{
    use ConfiguresProductCategoryForm;

    public function getTitle(): string
    {
        return 'Editar';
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
        return array_merge(
            [
                Action::make('saveTop')
                    ->label('Guardar')
                    ->icon('heroicon-o-check')
                    ->color('primary')
                    ->action('save'),
                Action::make('cancelTop')
                    ->label('Cancelar')
                    ->color('gray')
                    ->url(fn (): string => static::getResource()::getUrl('index')),
            ],
            parent::getHeaderActions()
        );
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
