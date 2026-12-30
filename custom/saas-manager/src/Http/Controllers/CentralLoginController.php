<?php

namespace Aureus\SaasManager\Http\Controllers;

use Aureus\SaasManager\Http\Middleware\IdentifyTenant;
use Aureus\SaasManager\Models\SuperAdmin;
use Aureus\SaasManager\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CentralLoginController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if (Auth::guard('super_admin')->check()) {
            return redirect('/super-admin');
        }

        $slug = IdentifyTenant::resolveSlugFromCookie($request);
        if ($slug) {
            $tenant = Tenant::where('slug', $slug)->first();
            if ($tenant && $tenant->isActive()) {
                try {
                    IdentifyTenant::activateTenant($tenant);
                    if (Auth::guard('web')->check()) {
                        return redirect('/admin');
                    }
                } catch (\Throwable) {
                }
            }
        } elseif (Auth::guard('web')->check()) {
            return redirect('/admin');
        }

        return view('saas-manager::login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $password = $credentials['password'];
        $remember = $request->boolean('remember');

        // 1. Verificar si es Super Admin (BD central)
        $superAdmin = SuperAdmin::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($superAdmin && Hash::check($password, $superAdmin->password)) {
            Auth::guard('super_admin')->login($superAdmin, $remember);
            $request->session()->regenerate();

            return redirect('/super-admin');
        }

        // 2. Buscar en todas las empresas activas
        $matches = [];
        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            if (! $tenant->isActive()) {
                continue;
            }

            try {
                $this->configureTempTenantConnection($tenant->db_name);
                $userRow = DB::connection('tenant_auth')
                    ->table('users')
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->first();

                if ($userRow && Hash::check($password, $userRow->password)) {
                    $matches[] = [
                        'tenant' => $tenant,
                        'user_id' => $userRow->id,
                    ];
                }
            } catch (\Throwable) {
                continue;
            }
        }

        if (count($matches) === 1) {
            return $this->loginIntoTenant($request, $matches[0]['tenant'], $matches[0]['user_id'], $remember);
        }

        if (count($matches) > 1) {
            $request->session()->put('saas_pending_login', [
                'remember' => $remember,
                'choices' => array_map(fn ($m) => [
                    'tenant_id' => $m['tenant']->id,
                    'user_id' => $m['user_id'],
                ], $matches),
            ]);

            return redirect('/saas/select-tenant');
        }

        // 3. Fallback: usuario en la BD central (ej. admin@example.com)
        $userModel = config('auth.providers.users.model');
        $centralUser = $userModel::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($centralUser && Hash::check($password, $centralUser->password)) {
            Auth::guard('web')->login($centralUser, $remember);
            $request->session()->regenerate();

            return redirect('/admin')
                ->withCookie(IdentifyTenant::forgetTenantCookie());
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->withErrors(['email' => 'Correo o contraseña incorrectos.']);
    }

    public function showSelectTenant(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('saas_pending_login');
        if (! $pending || empty($pending['choices'])) {
            return redirect('/login');
        }

        $tenantIds = array_column($pending['choices'], 'tenant_id');
        $tenants = Tenant::whereIn('id', $tenantIds)->get();

        return view('saas-manager::select-tenant', [
            'tenants' => $tenants,
        ]);
    }

    public function selectTenant(Request $request): RedirectResponse
    {
        $request->validate([
            'tenant_id' => ['required', 'integer'],
        ]);

        $pending = $request->session()->get('saas_pending_login');
        if (! $pending || empty($pending['choices'])) {
            return redirect('/login');
        }

        $selectedId = (int) $request->input('tenant_id');
        $choice = collect($pending['choices'])->firstWhere('tenant_id', $selectedId);

        if (! $choice) {
            return redirect('/login');
        }

        $tenant = Tenant::findOrFail($selectedId);
        $request->session()->forget('saas_pending_login');

        return $this->loginIntoTenant($request, $tenant, $choice['user_id'], (bool) ($pending['remember'] ?? false));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')
            ->withCookie(IdentifyTenant::forgetTenantCookie());
    }

    protected function loginIntoTenant(Request $request, Tenant $tenant, int $userId, bool $remember): RedirectResponse
    {
        IdentifyTenant::activateTenant($tenant);

        $userModel = config('auth.providers.users.model');
        $user = $userModel::findOrFail($userId);

        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        return redirect('/admin')
            ->withCookie(IdentifyTenant::makeTenantCookie($tenant->slug, $request));
    }

    protected function configureTempTenantConnection(string $dbName): void
    {
        $baseConfig = config('database.connections.central');
        $baseConfig['database'] = $dbName;

        Config::set('database.connections.tenant_auth', $baseConfig);
        DB::purge('tenant_auth');
    }
}
