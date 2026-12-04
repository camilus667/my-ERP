<?php

namespace Aureus\SaasManager\Console\Commands;

use Aureus\SaasManager\Models\SuperAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'saas:superadmin:create {--name=Super Admin} {--email=} {--password=}';

    protected $description = 'Crea o actualiza un Super Admin para el panel central SaaS';

    public function handle(): int
    {
        $name = $this->option('name') ?: 'Super Admin';
        $email = $this->option('email') ?: $this->ask('Correo electrónico');
        $password = $this->option('password') ?: $this->secret('Contraseña');

        if (! $email || ! $password) {
            $this->error('El correo y la contraseña son obligatorios.');
            return self::FAILURE;
        }

        $admin = SuperAdmin::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
            ]
        );

        $this->info("Super Admin '{$admin->email}' creado/actualizado correctamente.");

        return self::SUCCESS;
    }
}
