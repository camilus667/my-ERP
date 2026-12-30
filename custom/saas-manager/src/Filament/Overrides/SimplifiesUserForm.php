<?php

namespace Aureus\SaasManager\Filament\Overrides;

use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as SchemaFacade;
use Webkul\Security\Enums\PermissionType;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Scopes\AllowedCompanyScope;
use Webkul\Support\Services\CompanyContext;

trait SimplifiesUserForm
{
    protected static function resolveDefaultCompanyId(): ?int
    {
        if (class_exists(CompanyContext::class)) {
            $company = app(CompanyContext::class)->currentCompany();
            if ($company?->id) {
                return (int) $company->id;
            }
        }

        if (class_exists(Company::class)) {
            $id = Company::withoutGlobalScope(AllowedCompanyScope::class)->orderBy('id')->value('id');

            return $id ? (int) $id : null;
        }

        return null;
    }

    protected static function resolveCompanyLocale(): string
    {
        if (class_exists(CompanyContext::class)) {
            $company = app(CompanyContext::class)->currentCompany();
            if ($company && ! empty($company->partner?->lang)) {
                return (string) $company->partner->lang;
            }
        }

        return (string) config('app.locale', 'es');
    }

    protected function simplifyUserSchema(Schema $schema): Schema
    {
        $multiCompanyTitle = mb_strtolower(trim((string) __('security::filament/resources/user.form.sections.multi-company.title')));

        $hideWalk = function (array $components) use (&$hideWalk, $multiCompanyTitle): void {
            foreach ($components as $component) {
                if ($component instanceof Section) {
                    $heading = mb_strtolower(trim((string) $component->getHeading()));
                    if (
                        $heading === $multiCompanyTitle
                        || in_array($heading, ['multiempresa', 'multi-company', 'multi company'], true)
                    ) {
                        $component->hidden();
                        continue;
                    }
                }

                if (method_exists($component, 'getName')) {
                    $name = $component->getName();

                    if ($name === 'resource_permission') {
                        $component->hidden()->required(false)->dehydrated(true)->default(PermissionType::GLOBAL->value);
                    } elseif ($name === 'teams') {
                        $component->hidden()->required(false)->dehydrated(false);
                    } elseif ($name === 'language') {
                        $component->hidden()->required(false)->dehydrated(true)->default(fn (): string => static::resolveCompanyLocale());
                    } elseif ($name === 'allowed_companies') {
                        $component->hidden()->required(false)->dehydrated(false);
                    } elseif ($name === 'default_company_id') {
                        $component->hidden()->required(false)->dehydrated(true)->default(fn (): ?int => static::resolveDefaultCompanyId());
                    }
                }

                if (method_exists($component, 'getDefaultChildComponents')) {
                    $hideWalk($component->getDefaultChildComponents());
                }
            }
        };

        $hideWalk($schema->getComponents(withHidden: true));

        $hasCatCol = SchemaFacade::hasTable('users')
            && SchemaFacade::hasColumn('users', 'pos_default_category_id')
            && SchemaFacade::hasTable('products_categories');
        $hasCfgCol = SchemaFacade::hasTable('users')
            && SchemaFacade::hasColumn('users', 'pos_default_config_id')
            && SchemaFacade::hasTable('pos_configs');

        if ($hasCatCol || $hasCfgCol) {
            $posFields = [];

            if ($hasCfgCol) {
                $configs = DB::table('pos_configs')
                    ->whereNull('deleted_at')
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all();

                $posFields[] = Select::make('pos_default_config_id')
                    ->label('Caja asignada en POS')
                    ->options($configs)
                    ->placeholder('Elegir al ingresar')
                    ->native(false)
                    ->nullable();
            }

            if ($hasCatCol) {
                $categories = DB::table('products_categories')
                    ->whereNotNull('parent_id')
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all();

                $posFields[] = Select::make('pos_default_category_id')
                    ->label('Categoría inicial en POS')
                    ->options($categories)
                    ->placeholder('Todas las categorías')
                    ->native(false)
                    ->nullable();
            }

            $existing = $schema->getComponents(withHidden: true);
            $existing[] = Section::make('Punto de venta')
                ->compact()
                ->extraAttributes(['class' => 'pos-discount-row-section'])
                ->schema($posFields);

            $schema->components($existing);
        }

        return $schema;
    }

    protected function applyDefaultUserFields(array $data, bool $isCreate = false): array
    {
        $data['language'] = static::resolveCompanyLocale();
        $data['resource_permission'] = PermissionType::GLOBAL->value;

        if (empty($data['default_company_id'])) {
            $companyId = static::resolveDefaultCompanyId();
            if ($companyId) {
                $data['default_company_id'] = $companyId;
            }
        }

        return $data;
    }
}
