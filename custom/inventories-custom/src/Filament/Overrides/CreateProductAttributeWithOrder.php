<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\PosModern\Models\PosModernAttributeSetting;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource\Pages\CreateProductAttribute;

class CreateProductAttributeWithOrder extends CreateProductAttribute
{
    use ConfiguresAttributeOrderForm;

    public function form(Schema $schema): Schema
    {
        return $this->applyCompactAttributeLayout(parent::form($schema), false);
    }

    protected function getHeaderActions(): array
    {
        return array_merge([
            Action::make('topCreate')
                ->label('Crear')
                ->icon('heroicon-m-check')
                ->color('primary')
                ->action(fn () => $this->create()),
            Action::make('topCancel')
                ->label('Cancelar')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ], parent::getHeaderActions());
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function afterCreate(): void
    {
        if (method_exists(get_parent_class($this), 'afterCreate')) {
            parent::afterCreate();
        }

        PosModernAttributeSetting::query()->updateOrCreate(
            ['attribute_id' => $this->record->id],
            ['manual_order' => (bool) ($this->data['pos_manual_order'] ?? false)]
        );
    }
}
