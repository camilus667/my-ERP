<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\CreateProduct;

class CreateProductWithQuickSetup extends CreateProduct
{
    use RelabelsReferenceField;
    use SimplifiesProductForm;

    public function form(Schema $schema): Schema
    {
        return $this->simplifyProductForm(self::relabelReferenceInSchema(parent::form($schema)));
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
}
