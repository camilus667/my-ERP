<?php

namespace Aureus\SaasManager\Services;

use Aureus\SaasManager\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantProvisioner
{
    public function provision(Tenant $tenant, string $adminPassword): void
    {
        $dbName = $this->sanitizeIdentifier($tenant->db_name);
        $templateKey = $tenant->template ?? 'blank';
        $templateConfig = config("saas.templates.{$templateKey}");
        $templateDb = $templateConfig['db_template'] ?? null;
        $baseTemplate = config('saas.base_template_db', 'aureus_tpl_base');

        $resolvedTemplate = ($templateDb && $this->databaseExists($templateDb))
            ? $templateDb
            : ($this->databaseExists($baseTemplate) ? $baseTemplate : null);

        $exists = DB::connection('central')
            ->selectOne('SELECT 1 FROM pg_database WHERE datname = ?', [$dbName]);

        if (! $exists) {
            if ($resolvedTemplate) {
                $safeTpl = $this->sanitizeIdentifier($resolvedTemplate);
                DB::connection('central')->statement("CREATE DATABASE \"{$dbName}\" TEMPLATE \"{$safeTpl}\"");
                $this->configureTenantConnection($dbName);
                $this->updateClonedTenantAdmin($tenant, $adminPassword);
            } else {
                DB::connection('central')->statement("CREATE DATABASE \"{$dbName}\"");
                $this->configureTenantConnection($dbName);
                $this->migrateAndSeedFreshTenant($tenant, $adminPassword);
            }

            ChartOfAccountsTranslator::translateConnection('tenant');
            DefaultRolesService::syncRolesOnConnection('tenant');
            GeoDataService::syncOnConnection('tenant');
        }

        $storagePath = storage_path("tenants/{$tenant->slug}/app/public");
        if (! File::isDirectory($storagePath)) {
            File::makeDirectory($storagePath, 0755, true);
        }

        if ($resolvedTemplate) {
            $tplStorage = storage_path("tenants/_templates/{$resolvedTemplate}/app/public");
            if (File::isDirectory($tplStorage)) {
                File::copyDirectory($tplStorage, $storagePath);
            }
        }
    }

    public function saveAsTemplate(Tenant $sourceTenant, string $targetTemplateKey = 'blank'): string
    {
        $sourceDb = $this->sanitizeIdentifier($sourceTenant->db_name);
        $templateConfig = config("saas.templates.{$targetTemplateKey}");
        $rawTarget = ($templateConfig['db_template'] ?? null) ?: config('saas.base_template_db', 'aureus_tpl_base');
        $targetDb = $this->sanitizeIdentifier($rawTarget);

        // Cerrar conexiones activas a la BD origen y destino para poder clonar en PostgreSQL
        DB::connection('central')->select(
            'SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname IN (?, ?) AND pid <> pg_backend_pid()',
            [$sourceDb, $targetDb]
        );

        DB::connection('central')->statement("DROP DATABASE IF EXISTS \"{$targetDb}\"");
        DB::connection('central')->statement("CREATE DATABASE \"{$targetDb}\" TEMPLATE \"{$sourceDb}\"");

        $this->configureTenantConnection($targetDb);
        ChartOfAccountsTranslator::translateConnection('tenant');
        DefaultRolesService::syncRolesOnConnection('tenant');
        GeoDataService::syncOnConnection('tenant');

        $sourceStorage = storage_path("tenants/{$sourceTenant->slug}/app/public");
        $tplStorage = storage_path("tenants/_templates/{$targetDb}/app/public");
        if (File::isDirectory($sourceStorage)) {
            File::ensureDirectoryExists($tplStorage);
            File::copyDirectory($sourceStorage, $tplStorage);
        }

        return $targetDb;
    }

    public function databaseExists(string $dbName): bool
    {
        return (bool) DB::connection('central')
            ->selectOne('SELECT 1 FROM pg_database WHERE datname = ?', [$dbName]);
    }

    public function configureTenantConnection(string $dbName): void
    {
        $baseConfig = config('database.connections.central');
        $baseConfig['database'] = $dbName;

        Config::set('database.connections.tenant', $baseConfig);
        DB::purge('tenant');
    }

    protected function updateClonedTenantAdmin(Tenant $tenant, string $adminPassword): void
    {
        $conn = DB::connection('tenant');

        if ($conn->getSchemaBuilder()->hasTable('companies')) {
            $conn->table('companies')->where('id', 1)->update([
                'name' => $tenant->name,
                'email' => $tenant->admin_email,
                'updated_at' => now(),
            ]);
        }

        if ($conn->getSchemaBuilder()->hasTable('users')) {
            $firstUser = $conn->table('users')->orderBy('id')->first();
            if ($firstUser) {
                $conn->table('users')->where('id', $firstUser->id)->update([
                    'name' => 'Admin',
                    'email' => $tenant->admin_email,
                    'password' => Hash::make($adminPassword),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    protected function migrateAndSeedFreshTenant(Tenant $tenant, string $adminPassword): void
    {
        Artisan::call('migrate', [
            '--database' => 'tenant',
            '--force' => true,
        ]);

        $conn = DB::connection('tenant');
        if ($conn->getSchemaBuilder()->hasTable('users')) {
            $conn->table('users')->insert([
                'name' => 'Admin',
                'email' => $tenant->admin_email,
                'password' => Hash::make($adminPassword),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    protected function sanitizeIdentifier(string $value): string
    {
        return Str::of($value)->replaceMatches('/[^a-zA-Z0-9_]/', '_')->toString();
    }
}
