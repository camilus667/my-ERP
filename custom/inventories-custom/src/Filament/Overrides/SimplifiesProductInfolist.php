<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Webkul\Inventory\Enums\LocationType;
use Webkul\Support\Models\Company;

trait SimplifiesProductInfolist
{
    /**
     * @var array<string, mixed>
     */
    protected array $extractedEntries = [];

    protected function simplifyProductInfolist(Schema $schema): Schema
    {
        $this->extractedEntries = [];
        $this->collectNamedEntries($schema->getComponents());

        $currency = Company::with('currency')->orderBy('id')->first()?->currency;
        $symbol = $currency?->symbol ?: ($currency?->name ?: '');
        $priceLabel = $symbol !== '' ? "Precio {$symbol}" : 'Precio';
        $costLabel  = $symbol !== '' ? "Costo {$symbol}" : 'Costo';

        $name        = $this->extractedEntries['name'] ?? TextEntry::make('name')->label('Nombre');
        $description = $this->extractedEntries['description'] ?? TextEntry::make('description')->label('Descripción');
        $type        = $this->extractedEntries['type'] ?? TextEntry::make('type')->label('Tipo');
        $category    = $this->extractedEntries['category.name'] ?? TextEntry::make('category.name')->label('Categoría');
        $reference   = $this->extractedEntries['reference'] ?? TextEntry::make('reference')->label('Código');
        $barcode     = $this->extractedEntries['barcode'] ?? TextEntry::make('barcode')->label('Código de barras');

        $name->label('Nombre')->weight('bold')->size('lg');
        $description->label('Descripción')->placeholder('Sin descripción');
        $type->label('Tipo')->placeholder('—');
        $category->label('Categoría')->placeholder('—');
        $reference->label('Código')->placeholder('—');
        $barcode->label('Código de barras')->placeholder('—');

        $priceEntry = TextEntry::make('price_display')
            ->label($priceLabel)
            ->state(function ($record): string {
                if ($record && method_exists($record, 'variants') && $record->variants()->exists()) {
                    $min = (float) $record->variants()->min('price');
                    $max = (float) $record->variants()->max('price');
                    if ($min !== $max) {
                        return number_format($min, 2, '.', ',').' – '.number_format($max, 2, '.', ',');
                    }

                    return number_format($min, 2, '.', ',');
                }

                return number_format((float) ($record->price ?? 0), 2, '.', ',');
            });

        $costEntry = TextEntry::make('cost_display')
            ->label($costLabel)
            ->state(function ($record): string {
                if ($record && method_exists($record, 'variants') && $record->variants()->exists()) {
                    $min = (float) $record->variants()->min('cost');
                    $max = (float) $record->variants()->max('cost');
                    if ($min !== $max) {
                        return number_format($min, 2, '.', ',').' – '.number_format($max, 2, '.', ',');
                    }

                    return number_format($min, 2, '.', ',');
                }

                return number_format((float) ($record->cost ?? 0), 2, '.', ',');
            });

        $stockEntry = TextEntry::make('total_stock_summary')
            ->label('Disponible')
            ->state(function ($record): string {
                if (! $record) {
                    return '0';
                }
                $ids = method_exists($record, 'variants') && $record->variants()->exists()
                    ? $record->variants()->pluck('id')->all()
                    : [$record->id];

                $qty = (float) DB::table('inventories_product_quantities as pq')
                    ->join('inventories_locations as loc', 'loc.id', '=', 'pq.location_id')
                    ->whereIn('pq.product_id', $ids)
                    ->where('loc.type', LocationType::INTERNAL->value)
                    ->where('loc.is_scrap', false)
                    ->sum('pq.quantity');

                return fmod($qty, 1.0) === 0.0
                    ? (string) (int) $qty
                    : rtrim(rtrim(number_format($qty, 4, '.', ''), '0'), '.');
            });

        $variantsCountEntry = TextEntry::make('variants_summary')
            ->label('Variantes')
            ->state(fn ($record): string => ($record && method_exists($record, 'variants')) ? (string) $record->variants()->count() : '0');

        $imageEntry = ImageEntry::make('images')
            ->hiddenLabel()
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
                        return url('/pos-modern/media/'.$clean);
                    }

                    return url('/storage/'.$clean);
                }, $list)));

                return ! empty($urls) ? $urls : null;
            })
            ->placeholder('Sin imagen');

        $leftColumn = Grid::make(1)
            ->schema([
                Section::make()
                    ->compact()
                    ->schema([$name, $description]),
                Section::make('Variantes')
                    ->compact()
                    ->visible(fn ($record): bool => (bool) ($record && method_exists($record, 'variants') && $record->variants()->exists()))
                    ->schema([
                        ViewEntry::make('variants_detail_table')
                            ->hiddenLabel()
                            ->view('inventories-custom::infolists.variants-table'),
                    ]),
            ])
            ->columnSpan(['default' => 1, 'md' => 7]);

        $rightColumn = Grid::make(1)
            ->schema([
                Section::make('Configuración y precios')
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 2, 'sm' => 2])
                            ->schema([$type, $category])
                            ->columnSpanFull(),
                        Grid::make(['default' => 1, 'sm' => 2])
                            ->schema([$reference, $barcode])
                            ->columnSpanFull(),
                        Grid::make(['default' => 2, 'sm' => 2])
                            ->schema([$priceEntry, $costEntry])
                            ->columnSpanFull(),
                        Grid::make(['default' => 2, 'sm' => 2])
                            ->schema([$variantsCountEntry, $stockEntry])
                            ->columnSpanFull(),
                    ]),
                Section::make('Imagen')
                    ->compact()
                    ->schema([$imageEntry]),
            ])
            ->columnSpan(['default' => 1, 'md' => 5]);

        return $schema->components([
            Grid::make(['default' => 1, 'md' => 12])
                ->schema([$leftColumn, $rightColumn])
                ->columnSpanFull(),
        ]);
    }

    private function collectNamedEntries(array $components): void
    {
        $wanted = ['name', 'description', 'type', 'category.name', 'reference', 'barcode'];

        foreach ($components as $component) {
            if (method_exists($component, 'getName')) {
                $name = $component->getName();
                if (in_array($name, $wanted, true) && ! isset($this->extractedEntries[$name])) {
                    $this->extractedEntries[$name] = $component;
                }
            }

            if (method_exists($component, 'getDefaultChildComponents')) {
                $this->collectNamedEntries($component->getDefaultChildComponents());
            }
        }
    }
}
