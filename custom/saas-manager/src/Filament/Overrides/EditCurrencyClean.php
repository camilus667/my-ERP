<?php

namespace Aureus\SaasManager\Filament\Overrides;

use Filament\Schemas\Schema;
use Webkul\Support\Filament\Forms\Components\Repeater;
use Webkul\Support\Filament\Resources\CurrencyResource\Pages\EditCurrency;

class EditCurrencyClean extends EditCurrency
{
    public function form(Schema $schema): Schema
    {
        $schema = parent::form($schema);

        foreach ($schema->getFlatComponents(withHidden: true) as $component) {
            if ($component instanceof Repeater && $component->getName() === 'rates') {
                $component->minItems(0);
            }
        }

        return $schema;
    }
}
