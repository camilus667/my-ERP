<?php

namespace Aureus\InventoriesCustom\Filament\Overrides;

use Aureus\PosModern\Models\PosModernAttributeSetting;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource\Pages\EditProductAttribute;

class EditProductAttributeWithOrder extends EditProductAttribute
{
    use ConfiguresAttributeOrderForm;

    /**
     * @var array<int, int>
     */
    protected array $initialOptionOrder = [];

    public function form(Schema $schema): Schema
    {
        return $this->applyCompactAttributeLayout(parent::form($schema));
    }

    protected function getHeaderActions(): array
    {
        return array_merge([
            Action::make('topSave')
                ->label('Guardar')
                ->icon('heroicon-m-check')
                ->color('primary')
                ->action(fn () => $this->save()),
            Action::make('topCancel')
                ->label('Cancelar')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ], parent::getHeaderActions());
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);

        $this->initialOptionOrder = $this->record->options()
            ->orderBy('sort')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $data['pos_manual_order'] = (bool) PosModernAttributeSetting::query()
            ->where('attribute_id', $this->record->id)
            ->value('manual_order');

        return $data;
    }

    protected function afterSave(): void
    {
        if (method_exists(get_parent_class($this), 'afterSave')) {
            parent::afterSave();
        }

        $newOrder = $this->record->options()
            ->orderBy('sort')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $reordered = ! empty($this->initialOptionOrder) && $newOrder !== $this->initialOptionOrder;
        $manualToggle = (bool) ($this->data['pos_manual_order'] ?? false);

        PosModernAttributeSetting::query()->updateOrCreate(
            ['attribute_id' => $this->record->id],
            ['manual_order' => $reordered ? true : $manualToggle]
        );
    }
}
