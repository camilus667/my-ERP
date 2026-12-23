<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Product\Models\Category;

trait ConfiguresProductCategoryForm
{
    /**
     * @var array<string, mixed>
     */
    protected array $extractedCategoryFields = [];

    protected function applyCompactCategoryForm(Schema $schema): Schema
    {
        $this->extractedCategoryFields = [];
        $this->collectCategoryFields($schema->getComponents());

        $name   = $this->extractedCategoryFields['name'] ?? null;
        $parent = $this->extractedCategoryFields['parent_id'] ?? null;

        if ($name && method_exists($name, 'columnSpan')) {
            $name->label('Nombre')->columnSpan(1);
        }

        if ($parent instanceof Select) {
            $allId = Category::where('name', 'All')->value('id');

            $parent
                ->label('Categoría padre')
                ->placeholder('Ninguna (categoría principal)')
                ->relationship(
                    name: 'parent',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn (Builder $query): Builder => $query->where('name', '!=', 'All'),
                )
                ->afterStateHydrated(function (Select $component, $state) use ($allId): void {
                    if ($allId && (int) $state === (int) $allId) {
                        $component->state(null);
                    }
                })
                ->dehydrateStateUsing(fn ($state) => $state ?: $allId)
                ->getOptionLabelFromRecordUsing(fn ($record): string => (string) ($record->name ?? ''))
                ->getOptionLabelUsing(function ($value) use ($allId): ?string {
                    if (! $value || ($allId && (int) $value === (int) $allId)) {
                        return null;
                    }

                    $name = Category::whereKey($value)->value('name');

                    return ($name && $name !== 'All') ? (string) $name : null;
                })
                ->columnSpan(1);
        }

        $colorPicker = ColorPicker::make('pos_color')
            ->label('Color representativo (RGB)')
            ->rgb()
            ->helperText('Se aplica al chip de la categoría en el POS con contraste automático.')
            ->dehydrated(false);

        $generalSection = Section::make('Datos de la categoría')
            ->compact()
            ->schema([
                Grid::make(['default' => 1, 'sm' => 2])
                    ->schema(array_values(array_filter([$name, $parent])))
                    ->columnSpanFull(),
            ])
            ->columnSpan(['default' => 1, 'lg' => 7]);

        $colorSection = Section::make('Color en POS')
            ->compact()
            ->schema([$colorPicker])
            ->columnSpan(['default' => 1, 'lg' => 5]);

        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 12])
                ->schema([$generalSection, $colorSection])
                ->columnSpanFull(),
        ]);
    }

    private function collectCategoryFields(array $components): void
    {
        foreach ($components as $component) {
            if (method_exists($component, 'getName')) {
                $name = $component->getName();
                if (in_array($name, ['name', 'parent_id'], true) && ! isset($this->extractedCategoryFields[$name])) {
                    $this->extractedCategoryFields[$name] = $component;
                }
            }

            if (method_exists($component, 'getDefaultChildComponents')) {
                $this->collectCategoryFields($component->getDefaultChildComponents());
            }
        }
    }
}
