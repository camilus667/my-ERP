<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\InventoriesCustom\Filament\Actions\QuickProductSetupAction;
use Aureus\InventoriesCustom\Support\VariantOrderHelper;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageAttributes;
use Webkul\Product\Models\AttributeOption;

class ManageAttributesOrdered extends ManageAttributes
{
    public function form(Schema $schema): Schema
    {
        $schema = parent::form($schema);

        foreach ($schema->getComponents() as $component) {
            if ($component instanceof Select && $component->getName() === 'options') {
                $component->options(function (Get $get): array {
                    $attributeId = (int) $get('attribute_id');
                    if (! $attributeId) {
                        return [];
                    }

                    $options = AttributeOption::query()
                        ->where('attribute_id', $attributeId)
                        ->get();

                    return VariantOrderHelper::sortAttributeOptions($options, $attributeId)
                        ->pluck('name', 'id')
                        ->all();
                });
            }
        }

        return $schema;
    }

    public function table(Table $table): Table
    {
        $table = parent::table($table);

        $valuesColumn = $table->getColumn('values.attributeOption.name');
        if ($valuesColumn instanceof TextColumn) {
            $valuesColumn->state(function ($record): array {
                $attributeId = (int) $record->attribute_id;
                $options = $record->values
                    ->map(fn ($v) => $v->attributeOption)
                    ->filter();

                return VariantOrderHelper::sortAttributeOptions($options, $attributeId)
                    ->pluck('name')
                    ->all();
            });
        }

        return $table
            ->headerActions(array_merge(
                [QuickProductSetupAction::make(fn () => $this->getOwnerRecord())],
                $table->getHeaderActions()
            ))
            ->modifyQueryUsing(function (Builder $query): Builder {
            return $query->orderBy(
                'products_attributes.sort',
                'asc'
            )->leftJoin('products_attributes', 'products_attributes.id', '=', 'products_product_attributes.attribute_id')
                ->select('products_product_attributes.*');
        });
    }
}
