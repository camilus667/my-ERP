<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\InventoriesCustom\Filament\Actions\QuickProductSetupAction;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ViewProduct;

class ViewProductWithQuickSetup extends ViewProduct
{
    use HidesRedundantProductTabs;
    use RelabelsReferenceField;
    use SimplifiesProductInfolist;

    public function getTitle(): string
    {
        return 'Ver';
    }

    public function infolist(Schema $schema): Schema
    {
        return $this->simplifyProductInfolist(parent::infolist($schema));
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
            [QuickProductSetupAction::make(fn () => $this->getRecord())],
            $parentActions
        );
    }
}
