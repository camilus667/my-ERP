<?php

namespace Aureus\SaasManager\Console\Commands;

use Aureus\SaasManager\Models\Tenant;
use Aureus\SaasManager\Services\TenantProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class MigrateTenantsCommand extends Command
{
    protected $signature = 'saas:tenants:migrate';

    protected $description = 'Ejecuta las migraciones en todas las bases de datos de inquilinos';

    public function handle(TenantProvisioner $provisioner): int
    {
        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            $this->info("Migrando {$tenant->name} ({$tenant->db_name})...");
            $provisioner->configureTenantConnection($tenant->db_name);
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--force' => true,
            ]);
            $this->line(Artisan::output());
        }

        return self::SUCCESS;
    }
}
