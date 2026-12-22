<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

trait HidesRedundantProductTabs
{
    public function getRecordNavigationTabs(): array
    {
        return array_values(array_filter(
            parent::getRecordNavigationTabs(),
            function ($item): bool {
                $path = rtrim((string) parse_url((string) $item->getUrl(), PHP_URL_PATH), '/');

                return ! str_ends_with($path, '/attributes') && ! str_ends_with($path, '/quantities');
            }
        ));
    }
}
