<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Webkul\Product\Enums\ProductType;
use Webkul\Support\Models\Company;

trait SimplifiesProductForm
{
    /**
     * @var array<string, mixed>
     */
    protected array $extractedFields = [];

    protected function simplifyProductForm(Schema $schema): Schema
    {
        $this->extractedFields = [];
        $this->collectNamedFields($schema->getComponents());

        $name        = $this->extractedFields['name'] ?? null;
        $description = $this->extractedFields['description'] ?? null;
        $images      = $this->extractedFields['images'] ?? null;
        $type        = $this->extractedFields['type'] ?? null;
        $reference   = $this->extractedFields['reference'] ?? null;
        $barcode     = $this->extractedFields['barcode'] ?? null;
        $category    = $this->extractedFields['category_id'] ?? null;
        $price       = $this->extractedFields['price'] ?? null;
        $cost        = $this->extractedFields['cost'] ?? null;

        $type = Select::make('type')
            ->label('Tipo')
            ->options([
                ProductType::GOODS->value   => 'Productos',
                ProductType::SERVICE->value => 'Servicio',
            ])
            ->required()
            ->selectablePlaceholder(false)
            ->default(ProductType::GOODS->value)
            ->live()
            ->columnSpan(1);

        if ($reference && method_exists($reference, 'label')) {
            $reference->label('Código');
        }

        if ($barcode && method_exists($barcode, 'label')) {
            $barcode->label('Código de barras');
        }

        $currency = Company::with('currency')->orderBy('id')->first()?->currency;
        $symbol = $currency?->symbol ?: ($currency?->name ?: '');
        $priceLabel = $symbol !== '' ? "Precio {$symbol}" : 'Precio';
        $costLabel  = $symbol !== '' ? "Costo {$symbol}" : 'Costo';

        if ($cost && method_exists($cost, 'label')) {
            $cost->label($costLabel);
        }

        if ($price && method_exists($price, 'label')) {
            $price->label($priceLabel);
        }

        $hasVariants = fn ($record): bool => (bool) ($record && method_exists($record, 'variants') && $record->variants()->exists());
        $hasVariablePrice = function ($record) use ($hasVariants): bool {
            if (! $hasVariants($record)) {
                return false;
            }
            $min = (float) $record->variants()->min('price');
            $max = (float) $record->variants()->max('price');

            return $min !== $max;
        };
        $hasVariableCost = function ($record) use ($hasVariants): bool {
            if (! $hasVariants($record)) {
                return false;
            }
            $min = (float) $record->variants()->min('cost');
            $max = (float) $record->variants()->max('cost');

            return $min !== $max;
        };

        if ($cost && method_exists($cost, 'disabled')) {
            $cost
                ->disabled($hasVariants)
                ->dehydrated(fn ($record): bool => ! $hasVariants($record))
                ->visible(fn ($record): bool => ! $hasVariableCost($record));
        }

        if ($price && method_exists($price, 'disabled')) {
            $price
                ->helperText(null)
                ->disabled($hasVariants)
                ->dehydrated(fn ($record): bool => ! $hasVariants($record))
                ->visible(fn ($record): bool => ! $hasVariablePrice($record));
        }

        $priceVariableInput = TextInput::make('price_variable_display')
            ->label($priceLabel)
            ->formatStateUsing(function ($record): string {
                if (! $record || ! method_exists($record, 'variants')) {
                    return '—';
                }
                $min = (float) $record->variants()->min('price');
                $max = (float) $record->variants()->max('price');

                return number_format($min, 2, '.', ',').' – '.number_format($max, 2, '.', ',');
            })
            ->disabled()
            ->dehydrated(false)
            ->visible($hasVariablePrice)
            ->columnSpan(1);

        $costVariableInput = TextInput::make('cost_variable_display')
            ->label($costLabel)
            ->formatStateUsing(function ($record): string {
                if (! $record || ! method_exists($record, 'variants')) {
                    return '—';
                }
                $min = (float) $record->variants()->min('cost');
                $max = (float) $record->variants()->max('cost');

                return number_format($min, 2, '.', ',').' – '.number_format($max, 2, '.', ',');
            })
            ->disabled()
            ->dehydrated(false)
            ->visible($hasVariableCost)
            ->columnSpan(1);

        foreach ([$type, $category, $reference, $barcode, $price, $cost] as $field) {
            if ($field && method_exists($field, 'columnSpan')) {
                $field->columnSpan(1);
            }
        }

        if ($images instanceof FileUpload) {
            $images
                ->hiddenLabel()
                ->panelLayout('grid')
                ->openable()
                ->imagePreviewHeight('110')
                ->extraAttributes(['class' => 'prod-compact-image']);
        }

        $leftColumn = Grid::make(1)
            ->schema([
                Section::make()
                    ->compact()
                    ->schema(array_values(array_filter([$name, $description]))),
            ])
            ->columnSpan(['default' => 1, 'lg' => 7]);

        if ($category instanceof Select) {
            $category
                ->selectablePlaceholder(false)
                ->getOptionLabelFromRecordUsing(fn ($record): string => (string) ($record->name ?? ''))
                ->getOptionLabelUsing(fn ($value): ?string => $value ? \Webkul\Product\Models\Category::whereKey($value)->value('name') : null);
        }

        if ($category && method_exists($category, 'columnSpan')) {
            $category->columnSpan(1);
        }

        $rightConfig = array_values(array_filter([
            Grid::make(2)
                ->schema(array_values(array_filter([$type, $category])))
                ->extraAttributes(['class' => 'prod-type-cat-row'])
                ->columnSpanFull(),
            ($reference || $barcode)
                ? Grid::make(2)
                    ->schema(array_values(array_filter([$reference, $barcode])))
                    ->columnSpanFull()
                : null,
            ($price || $cost)
                ? Grid::make(2)
                    ->schema(array_values(array_filter([$price, $priceVariableInput, $cost, $costVariableInput])))
                    ->columnSpanFull()
                : null,
            Placeholder::make('variants_pricing_notice')
                ->hiddenLabel()
                ->content('Gestiona precios y costos en Variantes o Carga Rápida.')
                ->visible($hasVariants)
                ->columnSpanFull(),
        ]));

        $rightItems = [
            Section::make('Configuración y precios')
                ->compact()
                ->schema($rightConfig),
        ];

        if ($images) {
            $rightItems[] = Section::make('Imagen')
                ->compact()
                ->schema([$images]);
        }

        $rightColumn = Grid::make(1)
            ->schema($rightItems)
            ->columnSpan(['default' => 1, 'lg' => 5]);

        $hiddenKeepers = [
            Hidden::make('available_in_pos')->default(true),
        ];

        $layout = Grid::make(['default' => 1, 'lg' => 12])
            ->schema([$leftColumn, $rightColumn])
            ->columnSpanFull();

        return $schema->components(array_merge([$layout], $hiddenKeepers));
    }

    private function collectNamedFields(array $components): void
    {
        $wanted = ['name', 'description', 'images', 'type', 'reference', 'barcode', 'category_id', 'price', 'cost'];

        foreach ($components as $component) {
            if (method_exists($component, 'getName')) {
                $name = $component->getName();
                if (in_array($name, $wanted, true) && ! isset($this->extractedFields[$name])) {
                    $this->extractedFields[$name] = $component;
                }
            }

            if (method_exists($component, 'getDefaultChildComponents')) {
                $this->collectNamedFields($component->getDefaultChildComponents());
            }
        }
    }
}
