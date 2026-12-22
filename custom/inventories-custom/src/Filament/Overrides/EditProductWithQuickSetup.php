<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\InventoriesCustom\Filament\Actions\QuickProductSetupAction;
use Aureus\InventoriesCustom\Support\VariantOrderHelper;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\EditProduct;

class EditProductWithQuickSetup extends EditProduct
{
    use HidesRedundantProductTabs;
    use RelabelsReferenceField;
    use SimplifiesProductForm;

    public function getTitle(): string
    {
        return 'Editar';
    }

    public function form(Schema $schema): Schema
    {
        return $this->simplifyProductForm(self::relabelReferenceInSchema(parent::form($schema)));
    }

    protected function afterSave(): void
    {
        if (method_exists(get_parent_class($this), 'afterSave')) {
            parent::afterSave();
        }

        VariantOrderHelper::syncVariantNamesForParent($this->getRecord());
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        $parentActions = [];
        foreach (parent::getHeaderActions() as $action) {
            $name = method_exists($action, 'getName') ? $action->getName() : null;
            if ($name === 'updateQuantity') {
                continue;
            }
            if ($name === 'print') {
                $action->label('Etiquetas')->tooltip('Imprimir etiquetas');
            }
            $parentActions[] = $action;
        }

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
                QuickProductSetupAction::make(fn () => $this->getRecord()),
            ],
            $parentActions
        );
    }
}
