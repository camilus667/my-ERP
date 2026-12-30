<?php

namespace Aureus\SaasManager\Filament\Overrides;

use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as SchemaFacade;
use Illuminate\Support\Str;
use Webkul\Security\Filament\Resources\UserResource\Pages\CreateUser;

class CreateUserClean extends CreateUser
{
    use SimplifiesUserForm;

    public function form(Schema $schema): Schema
    {
        return $this->simplifyUserSchema(parent::form($schema));
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = $this->applyDefaultUserFields($data, isCreate: true);

        return parent::mutateFormDataBeforeCreate($data);
    }

    protected function afterCreate(): void
    {
        $companyId = static::resolveDefaultCompanyId();
        if ($companyId && $this->record && method_exists($this->record, 'allowedCompanies')) {
            $this->record->allowedCompanies()->syncWithoutDetaching([$companyId]);
        }

        if ($this->record?->id) {
            $updates = [];
            if (SchemaFacade::hasColumn('users', 'pos_default_category_id')) {
                $val = $this->data['pos_default_category_id'] ?? null;
                $updates['pos_default_category_id'] = $val ? (int) $val : null;
            }
            if (SchemaFacade::hasColumn('users', 'pos_default_config_id')) {
                $val = $this->data['pos_default_config_id'] ?? null;
                if ($val) {
                    $updates['pos_default_config_id'] = (int) $val;
                } elseif (SchemaFacade::hasTable('pos_configs')) {
                    $autoConfigId = $this->autoCreateRegisterForUser($this->record);
                    if ($autoConfigId) {
                        $updates['pos_default_config_id'] = $autoConfigId;
                    }
                }
            }
            if ($updates) {
                DB::table('users')->where('id', $this->record->id)->update($updates);
            }
        }
    }

    protected function autoCreateRegisterForUser(object $user): ?int
    {
        $template = DB::table('pos_configs')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->first();

        if (! $template) {
            return null;
        }

        $firstName = trim(explode(' ', trim((string) ($user->name ?? 'Caja')))[0] ?: 'Caja');
        $shortName = "Caja {$firstName}";
        $baseCode = Str::upper(Str::ascii(preg_replace('/[^A-Za-z0-9]/', '', $firstName) ?: 'CAJA'));
        $code = Str::limit($baseCode, 12, '');
        $suffix = 2;
        while (DB::table('pos_configs')->where('code', $code)->exists()) {
            $code = Str::limit($baseCode, 10, '') . $suffix;
            $suffix++;
        }

        $row = (array) $template;
        $templateId = $row['id'];
        unset($row['id']);
        $row['name'] = $shortName;
        $row['code'] = $code;
        $row['access_token'] = (string) Str::uuid();
        $row['sort'] = ((int) DB::table('pos_configs')->max('sort')) + 1;
        $row['created_at'] = now();
        $row['updated_at'] = now();

        $newId = DB::table('pos_configs')->insertGetId($row);

        if (SchemaFacade::hasTable('pos_config_payment_methods')) {
            foreach (DB::table('pos_config_payment_methods')->where('config_id', $templateId)->get() as $pm) {
                $pmRow = (array) $pm;
                unset($pmRow['id']);
                $pmRow['config_id'] = $newId;
                DB::table('pos_config_payment_methods')->insert($pmRow);
            }
        }

        if (SchemaFacade::hasTable('pos_modern_settings')) {
            $ms = DB::table('pos_modern_settings')->where('config_id', $templateId)->first();
            if ($ms) {
                $msRow = (array) $ms;
                unset($msRow['id']);
                $msRow['config_id'] = $newId;
                $msRow['created_at'] = now();
                $msRow['updated_at'] = now();
                DB::table('pos_modern_settings')->insert($msRow);
            }
        }

        return (int) $newId;
    }
}
