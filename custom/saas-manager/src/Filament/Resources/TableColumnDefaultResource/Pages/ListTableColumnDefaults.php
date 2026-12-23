<?php

namespace Aureus\SaasManager\Filament\Resources\TableColumnDefaultResource\Pages;

use Aureus\SaasManager\Filament\Resources\TableColumnDefaultResource;
use Aureus\SaasManager\Models\TableColumnDefault;
use Aureus\SaasManager\Services\TableColumnManagerService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

class ListTableColumnDefaults extends Page
{
    protected static string $resource = TableColumnDefaultResource::class;

    protected static ?string $title = 'Columnas por Defecto (Empresa Base)';

    protected string $view = 'saas-manager::table-column-defaults';

    public string $activeModule = 'Contacto';

    /** @var array<string, array<string, mixed>> */
    public array $cards = [];

    public function mount(): void
    {
        $this->loadCards();
    }

    public function setModule(string $module): void
    {
        $this->activeModule = $module;
    }

    public function loadCards(): void
    {
        TableColumnManagerService::ensureTableExists();

        $catalog = TableColumnManagerService::getCatalog();
        $allSaved = TableColumnDefault::query()
            ->orderByRaw('CASE WHEN tenant_id IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('updated_at')
            ->get();

        $cards = [];

        foreach ($catalog as $groupKey => $meta) {
            $possibleKeys = array_merge([$groupKey], $meta['tables']);
            $saved = $allSaved->first(fn (TableColumnDefault $row) => in_array($row->table_key, $possibleKeys, true));
            $extracted = TableColumnManagerService::extractColumnsFromPage($meta['tables'][0]);

            $savedCols = collect($saved?->columns_state ?? [])
                ->filter(fn ($col) => is_array($col) && filled($col['name'] ?? null))
                ->map(fn ($col) => [
                    'name'      => (string) $col['name'],
                    'label'     => filled($col['label'] ?? null) ? (string) $col['label'] : (string) $col['name'],
                    'isToggled' => (bool) ($col['isToggled'] ?? false),
                    'isHidden'  => (bool) ($col['isHidden'] ?? false),
                ])
                ->values()
                ->all();

            $columns = ! empty($extracted)
                ? (! empty($savedCols) ? TableColumnManagerService::mergeWithDefault($savedCols, $extracted) : $extracted)
                : $savedCols;

            // Garantizar que isHidden siempre exista como booleano y usar los mismos nombres abreviados del ERP
            $isProductOrVariant = in_array($groupKey, ['inventory:products', 'inventory:variants', 'inventory:quantities'], true);
            $columns = array_values(array_map(function (array $c) use ($isProductOrVariant): array {
                $name = (string) ($c['name'] ?? '');
                $label = (string) ($c['label'] ?? $name);
                $lower = mb_strtolower(trim($label));

                if ($name === 'images' || $lower === 'imágenes' || $lower === 'imagenes') {
                    $label = 'Img';
                } elseif ($name === 'on_hand' || $lower === 'disponible') {
                    $label = 'Disp.';
                } elseif ($name === 'forecasted' || $lower === 'previsto') {
                    $label = 'Prev.';
                } elseif ($isProductOrVariant && $name === 'reference') {
                    $label = 'Cod';
                } elseif ($isProductOrVariant && $name === 'cost') {
                    $label = 'Costo';
                } elseif ($isProductOrVariant && $name === 'price') {
                    $label = 'Precio';
                } elseif ($isProductOrVariant && $name === 'combinations') {
                    $label = 'Variante';
                } elseif ($isProductOrVariant && $name === 'barcode') {
                    $label = 'Barras';
                }

                return [
                    'name'      => $name,
                    'label'     => $label,
                    'isToggled' => (bool) ($c['isToggled'] ?? false) && empty($c['isHidden']),
                    'isHidden'  => (bool) ($c['isHidden'] ?? false),
                ];
            }, $columns));

            $cards[$groupKey] = [
                'key'        => $groupKey,
                'module'     => $meta['module'],
                'label'      => $meta['label'],
                'columns'    => $columns,
                'is_global'  => $saved?->tenant_id === null && $saved !== null,
                'updated_at' => $saved?->updated_at?->format('d/m/Y H:i'),
            ];
        }

        $this->cards = $cards;
    }

    public function saveCard(string $groupKey, array $columns): void
    {
        $catalog = TableColumnManagerService::getCatalog();
        if (! isset($catalog[$groupKey])) {
            return;
        }

        $clean = collect($columns)
            ->filter(fn ($col) => is_array($col) && filled($col['name'] ?? null))
            ->map(function ($col): array {
                $isHidden = (bool) ($col['isHidden'] ?? false);

                return [
                    'name'      => (string) $col['name'],
                    'label'     => filled($col['label'] ?? null) ? (string) $col['label'] : (string) $col['name'],
                    'isToggled' => $isHidden ? false : (bool) ($col['isToggled'] ?? false),
                    'isHidden'  => $isHidden,
                ];
            })
            ->values()
            ->all();

        $label = $catalog[$groupKey]['label'];

        TableColumnManagerService::saveForTenant(
            $groupKey,
            null,
            $clean,
            true,
            $label
        );

        $this->loadCards();

        Notification::make()
            ->title('Orden guardado')
            ->body("Default de Empresa Base actualizado para {$label}.")
            ->success()
            ->send();
    }

    public function getModules(): array
    {
        return ['Contacto', 'Inventario', 'Facturas', 'Punto de venta'];
    }
}
