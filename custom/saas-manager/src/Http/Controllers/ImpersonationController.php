<?php

namespace Aureus\SaasManager\Http\Controllers;

use Aureus\SaasManager\Http\Middleware\IdentifyTenant;
use Aureus\SaasManager\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ImpersonationController extends Controller
{
    public static function generateToken(Tenant $tenant): string
    {
        $token = Str::random(64);
        Cache::store('file')->put("saas_impersonate_{$token}", [
            'tenant_id' => $tenant->id,
            'email' => $tenant->admin_email,
        ], now()->addMinutes(2));

        return $token;
    }

    public function consume(Request $request): RedirectResponse
    {
        $token = $request->query('token');
        if (! $token) {
            abort(403, 'Token de acceso no proporcionado.');
        }

        $payload = Cache::store('file')->pull("saas_impersonate_{$token}");
        if (! $payload) {
            abort(403, 'El enlace de acceso ha expirado o ya fue utilizado.');
        }

        $currentTenant = app()->bound('currentTenant') ? app('currentTenant') : null;
        if (! $currentTenant) {
            $currentTenant = Tenant::find($payload['tenant_id']);
            if ($currentTenant) {
                IdentifyTenant::activateTenant($currentTenant);
            }
        }

        if (! $currentTenant || $currentTenant->id !== $payload['tenant_id']) {
            abort(403, 'El token no corresponde a esta empresa.');
        }

        $userModel = config('auth.providers.users.model');
        $user = $userModel::where('email', $payload['email'])->first() ?? $userModel::first();

        if (! $user) {
            abort(404, 'No se encontró un usuario administrador en esta empresa.');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect('/admin')
            ->withCookie(IdentifyTenant::makeTenantCookie($currentTenant->slug, $request));
    }
}
