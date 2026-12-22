<?php

namespace Aureus\SaasManager\Services;

use App\Support\BrandPalette;
use Aureus\SaasManager\Models\Tenant;
use Filament\Support\Colors\Color;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BrandingService
{
    public const TABLE = 'saas_global_branding';

    protected static ?array $cachedColors = null;

    public static function defaultColors(): array
    {
        return [
            'primary_color' => '#1d4ed8',
            'gray_color' => '#1e293b',
            'danger_color' => '#dc2626',
            'info_color' => '#0284c7',
            'success_color' => '#059669',
            'warning_color' => '#d97706',
        ];
    }

    public static function ensureTableExists(): void
    {
        try {
            $schema = Schema::connection('central');
            if (! $schema->hasTable(self::TABLE)) {
                $schema->create(self::TABLE, function (Blueprint $table): void {
                    $table->id();
                    $table->string('primary_color', 20);
                    $table->string('gray_color', 20);
                    $table->string('danger_color', 20);
                    $table->string('info_color', 20);
                    $table->string('success_color', 20);
                    $table->string('warning_color', 20);
                    $table->string('light_logo')->nullable();
                    $table->string('dark_logo')->nullable();
                    $table->string('favicon')->nullable();
                    $table->string('logo_height', 32)->nullable();
                    $table->timestamps();
                });
            } else {
                foreach (['light_logo', 'dark_logo', 'favicon', 'logo_height'] as $col) {
                    if (! $schema->hasColumn(self::TABLE, $col)) {
                        $schema->table(self::TABLE, function (Blueprint $table) use ($col): void {
                            $table->string($col, $col === 'logo_height' ? 32 : 255)->nullable();
                        });
                    }
                }
            }
        } catch (\Throwable) {
        }
    }

    public static function getBranding(): array
    {
        $colors = self::getColors();
        $logos = [
            'light_logo' => null,
            'dark_logo' => null,
            'favicon' => null,
            'logo_height' => null,
        ];

        try {
            self::ensureTableExists();
            $row = DB::connection('central')->table(self::TABLE)->orderBy('id')->first();
            if ($row) {
                $logos['light_logo'] = $row->light_logo ?? null;
                $logos['dark_logo'] = $row->dark_logo ?? null;
                $logos['favicon'] = $row->favicon ?? null;
                $logos['logo_height'] = $row->logo_height ?? null;
            }
        } catch (\Throwable) {
        }

        return array_merge($colors, $logos);
    }

    public static function saveBranding(array $data): void
    {
        self::saveColors($data);

        $conn = DB::connection('central');
        $existing = $conn->table(self::TABLE)->orderBy('id')->first();
        if ($existing) {
            $conn->table(self::TABLE)->where('id', $existing->id)->update([
                'light_logo' => $data['light_logo'] ?? $existing->light_logo ?? null,
                'dark_logo' => $data['dark_logo'] ?? $existing->dark_logo ?? null,
                'favicon' => $data['favicon'] ?? $existing->favicon ?? null,
                'logo_height' => $data['logo_height'] ?? $existing->logo_height ?? null,
                'updated_at' => now(),
            ]);
        }
    }

    public static function getColors(): array
    {
        if (self::$cachedColors !== null) {
            return self::$cachedColors;
        }

        $defaults = self::defaultColors();

        try {
            self::ensureTableExists();
            $row = DB::connection('central')->table(self::TABLE)->orderBy('id')->first();
            if ($row) {
                return self::$cachedColors = [
                    'primary_color' => $row->primary_color ?: $defaults['primary_color'],
                    'gray_color' => $row->gray_color ?: $defaults['gray_color'],
                    'danger_color' => $row->danger_color ?: $defaults['danger_color'],
                    'info_color' => $row->info_color ?: $defaults['info_color'],
                    'success_color' => $row->success_color ?: $defaults['success_color'],
                    'warning_color' => $row->warning_color ?: $defaults['warning_color'],
                ];
            }
        } catch (\Throwable) {
        }

        return self::$cachedColors = $defaults;
    }

    public static function saveColors(array $colors): void
    {
        self::ensureTableExists();
        $defaults = self::defaultColors();

        $payload = [
            'primary_color' => $colors['primary_color'] ?? $defaults['primary_color'],
            'gray_color' => $colors['gray_color'] ?? $defaults['gray_color'],
            'danger_color' => $colors['danger_color'] ?? $defaults['danger_color'],
            'info_color' => $colors['info_color'] ?? $defaults['info_color'],
            'success_color' => $colors['success_color'] ?? $defaults['success_color'],
            'warning_color' => $colors['warning_color'] ?? $defaults['warning_color'],
            'updated_at' => now(),
        ];

        $conn = DB::connection('central');
        $existing = $conn->table(self::TABLE)->orderBy('id')->first();
        if ($existing) {
            $conn->table(self::TABLE)->where('id', $existing->id)->update($payload);
        } else {
            $payload['created_at'] = now();
            $conn->table(self::TABLE)->insert($payload);
        }

        self::$cachedColors = null;
    }

    public static function getFilamentColors(): array
    {
        $colors = self::getColors();

        if (! class_exists(BrandPalette::class)) {
            return ['primary' => Color::Blue];
        }

        try {
            $primaryHue = BrandPalette::hueOf($colors['primary_color']);

            return [
                'primary' => BrandPalette::fromHex($colors['primary_color']),
                'gray' => BrandPalette::fromHex($colors['gray_color'], $primaryHue),
                'danger' => BrandPalette::fromHex($colors['danger_color']),
                'info' => BrandPalette::fromHex($colors['info_color']),
                'success' => BrandPalette::fromHex($colors['success_color']),
                'warning' => BrandPalette::fromHex($colors['warning_color']),
            ];
        } catch (\Throwable) {
            return ['primary' => Color::Blue];
        }
    }

    public static function applyToAllTenants(array $colors): int
    {
        $provisioner = app(TenantProvisioner::class);
        $updated = 0;

        foreach (Tenant::where('status', 'active')->get() as $tenant) {
            try {
                $provisioner->configureTenantConnection($tenant->db_name);
                $conn = DB::connection('tenant');
                if (! $conn->getSchemaBuilder()->hasTable('settings')) {
                    continue;
                }

                $brandingKeys = [
                    'primary_color',
                    'gray_color',
                    'danger_color',
                    'info_color',
                    'success_color',
                    'warning_color',
                    'light_logo',
                    'dark_logo',
                    'favicon',
                    'logo_height',
                ];

                foreach ($brandingKeys as $name) {
                    if (! array_key_exists($name, $colors)) {
                        continue;
                    }

                    $value = $colors[$name];
                    if ($name === 'logo_height' && empty($value)) {
                        $value = '2rem';
                    }

                    $payload = json_encode($value);
                    $exists = $conn->table('settings')
                        ->where('group', 'branding')
                        ->where('name', $name)
                        ->exists();

                    if ($exists) {
                        $conn->table('settings')
                            ->where('group', 'branding')
                            ->where('name', $name)
                            ->update(['payload' => $payload, 'updated_at' => now()]);
                    } else {
                        $conn->table('settings')->insert([
                            'group' => 'branding',
                            'name' => $name,
                            'locked' => false,
                            'payload' => $payload,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                $updated++;
            } catch (\Throwable) {
            }
        }

        return $updated;
    }
}
