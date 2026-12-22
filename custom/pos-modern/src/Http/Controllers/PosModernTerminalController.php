<?php

namespace Aureus\PosModern\Http\Controllers;

use App\Support\BrandPalette;
use Aureus\SaasManager\Http\Middleware\IdentifyTenant;
use Aureus\SaasManager\Models\Tenant;
use Aureus\SaasManager\Services\BrandingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Webkul\Partner\Models\Partner;
use Webkul\Support\Settings\BrandSettings;
use Webkul\Support\SupportServiceProvider;

class PosModernTerminalController extends Controller
{
    public function index(Request $request): \Illuminate\Contracts\View\View
    {
        if (config('database.default') !== 'tenant' && class_exists(Tenant::class)) {
            $defaultTenant = Tenant::query()->where('slug', 'empresa-base')->first();
            if ($defaultTenant) {
                IdentifyTenant::activateTenant($defaultTenant);
                Cookie::queue(IdentifyTenant::makeTenantCookie($defaultTenant->slug, $request));
            }
        }

        $user = Auth::user();
        $avatar = method_exists($user, 'getFilamentAvatarUrl') ? $user->getFilamentAvatarUrl() : null;

        $branding = $this->resolveBranding();

        return view('pos-modern::terminal', [
            'userName'      => $user?->name ?? 'Cajero',
            'userEmail'     => $user?->email ?? '',
            'userAvatar'    => $avatar,
            'backOffice'    => url('/admin'),
            'classicPos'    => url('/pos'),
            'logoutUrl'     => route('point-of-sale.pos.logout'),
            'csrfToken'     => csrf_token(),
            'locale'        => app()->getLocale(),
            'direction'     => class_exists(SupportServiceProvider::class) && SupportServiceProvider::isRtl() ? 'rtl' : 'ltr',
            'brandLogo'     => $branding['light_logo'],
            'darkBrandLogo' => $branding['dark_logo'],
            'favicon'       => $branding['favicon'],
            'cssVariables'  => $branding['css'],
            'assetVersion'  => @filemtime(__DIR__ . '/../../../public/dist/app.js') ?: time(),
        ]);
    }

    public function media(string $path): \Symfony\Component\HttpFoundation\Response
    {
        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');
        if ($clean === '') {
            abort(404);
        }

        if (Storage::disk('public')->exists($clean)) {
            $fullPath = Storage::disk('public')->path($clean);
            if (is_file($fullPath)) {
                return response()->file($fullPath);
            }
        }

        $publicFallback = public_path('storage/' . $clean);
        if (is_file($publicFallback)) {
            return response()->file($publicFallback);
        }

        abort(404);
    }

    protected function resolveBranding(): array
    {
        $defaults = class_exists(BrandingService::class)
            ? BrandingService::getColors()
            : [
                'primary_color' => '#1d4ed8',
                'gray_color'    => '#1e293b',
                'danger_color'  => '#dc2626',
                'info_color'    => '#0284c7',
                'success_color' => '#059669',
                'warning_color' => '#d97706',
            ];

        $lightLogo = null;
        $darkLogo = null;
        $favicon = asset('images/favicon.ico');

        try {
            if (class_exists(BrandSettings::class)) {
                $brand = settings(BrandSettings::class);
                foreach (['primary_color', 'gray_color', 'danger_color', 'info_color', 'success_color', 'warning_color'] as $key) {
                    if (! empty($brand->{$key})) {
                        $defaults[$key] = $brand->{$key};
                    }
                }
                if (! empty($brand->light_logo)) {
                    $lightLogo = $this->storageUrl($brand->light_logo);
                }
                if (! empty($brand->dark_logo)) {
                    $darkLogo = $this->storageUrl($brand->dark_logo);
                }
                if (! empty($brand->favicon)) {
                    $favicon = $this->storageUrl($brand->favicon);
                }
            }
        } catch (\Throwable) {
        }

        // Prioritize the tenant company's own logo (Mi Empresa -> Marca y contacto -> Logotipo)
        $companyLogoUrl = null;
        try {
            $companyLogo = DB::table('companies')
                ->join('partners_partners', 'companies.partner_id', '=', 'partners_partners.id')
                ->whereNotNull('partners_partners.avatar')
                ->orderBy('companies.id')
                ->value('partners_partners.avatar');

            if ($companyLogo) {
                $clean = ltrim($companyLogo, '/');
                if (Storage::disk('public')->exists($clean)) {
                    $companyLogoUrl = Storage::disk('public')->url($clean);
                } elseif (is_file(public_path('storage/' . $clean))) {
                    $companyLogoUrl = asset('storage/' . $clean);
                }
            }
        } catch (\Throwable) {
        }

        if ($companyLogoUrl) {
            $lightLogo = $companyLogoUrl;
            $darkLogo = $companyLogoUrl;
        } elseif (! $lightLogo && ! $darkLogo && is_file(public_path('images/logo.svg'))) {
            $lightLogo = asset('images/logo.svg');
        }

        $cssLines = [];
        if (class_exists(BrandPalette::class)) {
            $primaryHue = BrandPalette::hueOf($defaults['primary_color']);
            $map = [
                'blue'    => BrandPalette::fromHex($defaults['primary_color']),
                'slate'   => BrandPalette::fromHex($defaults['gray_color'], $primaryHue),
                'emerald' => BrandPalette::fromHex($defaults['success_color']),
                'amber'   => BrandPalette::fromHex($defaults['warning_color']),
                'red'     => BrandPalette::fromHex($defaults['danger_color']),
            ];
            foreach ($map as $twName => $shades) {
                foreach ($shades as $shade => $hex) {
                    $cssLines[] = "--color-{$twName}-{$shade}: {$hex};";
                }
            }
        }

        return [
            'light_logo' => $lightLogo,
            'dark_logo'  => $darkLogo ?: $lightLogo,
            'favicon'    => $favicon,
            'css'        => implode("\n        ", $cssLines),
        ];
    }

    protected function storageUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    public function asset(string $file): Response
    {
        abort_unless(in_array($file, ['app.js', 'app.css'], true), 404);

        $path = __DIR__ . '/../../../public/dist/' . $file;
        abort_unless(File::exists($path), 404);

        $mime = str_ends_with($file, '.css') ? 'text/css; charset=UTF-8' : 'application/javascript; charset=UTF-8';

        return response(File::get($path), 200, [
            'Content-Type'  => $mime,
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function partners(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $limit = min(max((int) $request->query('limit', 25), 1), 50);

        $query = Partner::query()
            ->select(['id', 'name', 'email', 'phone', 'mobile', 'street1', 'city'])
            ->orderBy('name');

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }

        return response()->json([
            'data' => $query->limit($limit)->get(),
        ]);
    }

    public function storePartner(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['nullable', 'email', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:64'],
            'mobile'  => ['nullable', 'string', 'max:64'],
            'street1' => ['nullable', 'string', 'max:255'],
            'city'    => ['nullable', 'string', 'max:128'],
        ]);

        $user = Auth::user();

        $partner = Partner::query()->create([
            'name'       => $data['name'],
            'email'      => $data['email'] ?? null,
            'phone'      => $data['phone'] ?? null,
            'mobile'     => $data['mobile'] ?? ($data['phone'] ?? null),
            'street1'    => $data['street1'] ?? null,
            'city'       => $data['city'] ?? null,
            'company_id' => $user?->default_company_id,
            'creator_id' => $user?->id,
            'sub_type'   => 'individual',
        ]);

        return response()->json([
            'data' => $partner->only(['id', 'name', 'email', 'phone', 'mobile', 'street1', 'city']),
        ], 201);
    }
}
