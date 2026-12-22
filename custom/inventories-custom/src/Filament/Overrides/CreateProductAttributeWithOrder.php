<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\PosModern\Models\PosModernAttributeSetting;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource\Pages\CreateProductAttribute;

class CreateProductAttributeWithOrder extends CreateProductAttribute
{
    use ConfiguresAttributeOrderForm;

    public function form(Schema $schema): Schema
    {
        return $this->applyCompactAttributeLayout(parent::form($schema), false);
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
