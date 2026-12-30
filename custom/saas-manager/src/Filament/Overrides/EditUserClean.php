<?php

namespace Aureus\SaasManager\Filament\Overrides;

use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as SchemaFacade;
use Webkul\Security\Filament\Resources\UserResource\Pages\EditUser;

class EditUserClean extends EditUser
{
    use SimplifiesUserForm;

    public function form(Schema $schema): Schema
    {
        return $this->simplifyUserSchema(parent::form($schema));
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = $this->applyDefaultUserFields($data, isCreate: false);

        return parent::mutateFormDataBeforeSave($data);
    }

    protected function afterSave(): void
    {
        if (! $this->record?->id) {
            return;
        }
        $updates = [];
        if (SchemaFacade::hasColumn('users', 'pos_default_category_id')) {
            $val = $this->data['pos_default_category_id'] ?? null;
            $updates['pos_default_category_id'] = $val ? (int) $val : null;
        }
        if (SchemaFacade::hasColumn('users', 'pos_default_config_id')) {
            $val = $this->data['pos_default_config_id'] ?? null;
            $updates['pos_default_config_id'] = $val ? (int) $val : null;
        }
        if ($updates) {
            DB::table('users')->where('id', $this->record->id)->update($updates);
        }
    }
}
