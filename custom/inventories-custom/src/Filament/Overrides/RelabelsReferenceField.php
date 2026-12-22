<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Webkul\Support\Models\Company;

trait RelabelsReferenceField
{
    protected static ?string $cachedCurrencySymbol = null;

    protected static function resolveCurrencySymbol(mixed $record = null): string
    {
        if ($record && $record->relationLoaded('company') && $record->company?->currency?->symbol) {
            return $record->company->currency->symbol;
        }

        if (self::$cachedCurrencySymbol === null) {
            $currency = Company::with('currency')->orderBy('id')->first()?->currency;
            self::$cachedCurrencySymbol = $currency?->symbol ?: ($currency?->name ?: '');
        }

        return self::$cachedCurrencySymbol;
    }

    protected static function relabelReferenceInTable(Table $table): Table
    {
        $column = $table->getColumn('reference');
        if ($column && method_exists($column, 'label')) {
            $column->label('Cod');
            if (method_exists($column, 'alignment')) {
                $column->alignment(Alignment::Center);
            }
        }

        $symbol = self::resolveCurrencySymbol();
        $uniformStyle = 'width: 1%; padding-left: 6px; padding-right: 6px; white-space: nowrap; text-align: center;';
        foreach (['price' => 'Precio', 'cost' => 'Costo'] as $colName => $label) {
            $moneyCol = $table->getColumn($colName);
            if ($moneyCol instanceof TextColumn) {
                $moneyCol
                    ->label($symbol !== '' ? "{$label} {$symbol}" : $label)
                    ->alignment(Alignment::Center)
                    ->extraHeaderAttributes(['style' => $uniformStyle])
                    ->extraCellAttributes(['style' => $uniformStyle])
                    ->formatStateUsing(fn ($state): string => ($state === null || $state === '') ? '—' : number_format((float) $state, 2, '.', ','));
            }
        }

        $imagesColumn = $table->getColumn('images');
        if ($imagesColumn instanceof ImageColumn) {
            $imagesColumn
                ->label('Img')
                ->alignment(Alignment::Center)
                ->checkFileExistence(false)
                ->getStateUsing(function ($record): ?array {
                    $imgs = $record->images ?? null;
                    if (empty($imgs)) {
                        return null;
                    }

                    $list = is_array($imgs) ? $imgs : [$imgs];
                    $urls = array_values(array_filter(array_map(function ($path): ?string {
                        $clean = ltrim((string) $path, '/');
                        if ($clean === '') {
                            return null;
                        }
                        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
                            return $clean;
                        }
                        if (Storage::disk('public')->exists($clean)) {
                            return url('/pos-modern/media/' . $clean);
                        }
                        if (is_file(public_path('storage/' . $clean))) {
                            return url('/storage/' . $clean);
                        }

                        return url('/storage/' . $clean);
                    }, $list)));

                    return ! empty($urls) ? $urls : null;
                });
        }

        return $table;
    }

    protected static function relabelReferenceInSchema(Schema $schema): Schema
    {
        self::relabelReferenceComponents($schema->getComponents());

        return $schema;
    }

    private static function relabelReferenceComponents(array $components): void
    {
        foreach ($components as $component) {
            if (method_exists($component, 'getName') && $component->getName() === 'reference' && method_exists($component, 'label')) {
                $component->label('Código');
            }

            if (method_exists($component, 'getDefaultChildComponents')) {
                self::relabelReferenceComponents($component->getDefaultChildComponents());
            }
        }
    }
}
