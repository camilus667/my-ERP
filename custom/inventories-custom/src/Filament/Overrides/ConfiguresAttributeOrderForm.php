<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

trait ConfiguresAttributeOrderForm
{
    protected function applyCompactAttributeLayout(Schema $schema, bool $defaultManualOrder = false): Schema
    {
        $components = $schema->getComponents();

        $generalSection = $components[0] ?? null;
        $optionsSection = $components[1] ?? null;

        if ($generalSection instanceof Section) {
            $generalSection->compact();
            $this->compactRadioFields($generalSection->getDefaultChildComponents());
        }

        if ($optionsSection instanceof Section) {
            $optionsSection
                ->compact()
                ->columnSpan(['default' => 1, 'lg' => 8]);
            $this->enableOptionsReorder($optionsSection->getDefaultChildComponents());
        }

        $orderSection = Section::make('Orden en POS Moderno')
            ->compact()
            ->hidden(function ($get, $record): bool {
                $type = $get('type') ?? ($record?->type ?? null);
                $typeVal = is_object($type) && isset($type->value) ? (string) $type->value : (string) $type;
                $name = mb_strtolower(trim((string) ($get('name') ?? ($record?->name ?? ''))));

                return $typeVal === 'color' || $name === 'color';
            })
            ->schema([
                Toggle::make('pos_manual_order')
                    ->label('Priorizar orden manual en POS')
                    ->helperText('Desactivado: orden lógico automático (XS, S, M, L, XL, 2XL o numérico). Al arrastrar filas, se activa solo.')
                    ->default($defaultManualOrder)
                    ->dehydrated(false),
            ]);

        $leftColumn = Grid::make(1)
            ->schema(array_values(array_filter([$generalSection, $orderSection])))
            ->columnSpan(['default' => 1, 'lg' => 4]);

        $rightItems = $optionsSection ? [$optionsSection] : array_slice($components, 1);

        $layoutGrid = Grid::make(['default' => 1, 'lg' => 12])
            ->schema(array_merge([$leftColumn], $rightItems))
            ->columnSpanFull();

        return $schema->components([$layoutGrid]);
    }

    protected function compactRadioFields(array $components): void
    {
        foreach ($components as $component) {
            if ($component instanceof Radio) {
                $component->inline()->inlineLabel(false);
            }

            if (method_exists($component, 'getDefaultChildComponents')) {
                $this->compactRadioFields($component->getDefaultChildComponents());
            }
        }
    }

    protected function enableOptionsReorder(array $components): void
    {
        foreach ($components as $component) {
            if ($component instanceof Repeater) {
                $component
                    ->compact()
                    ->addActionLabel('Añadir opción')
                    ->orderColumn('sort')
                    ->reorderable(true)
                    ->reorderableWithDragAndDrop(true)
                    ->reorderableWithButtons(false);
            }

            if (method_exists($component, 'getDefaultChildComponents')) {
                $this->enableOptionsReorder($component->getDefaultChildComponents());
            }
        }
    }
}
