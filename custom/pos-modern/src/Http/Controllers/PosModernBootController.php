<?php

namespace Aureus\PosModern\Http\Controllers;

use Aureus\PosModern\Models\PosModernCategoryColor;
use Aureus\PosModern\Models\PosModernDiscount;
use Aureus\PosModern\Models\PosModernSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Webkul\PointOfSale\Models\Config;
use Webkul\PointOfSale\Support\PosAccess;
use Webkul\Product\Models\Category as ProductCategory;
use Webkul\Product\Models\Product;

class PosModernBootController extends Controller
{
    public function boot(Config $config): JsonResponse
    {
        if (class_exists(PosAccess::class)) {
            abort_unless(PosAccess::reachesConfig($config), 403);
        }

        $settings = PosModernSetting::forConfig($config);

        $discounts = PosModernDiscount::query()
            ->currentlyValid()
            ->orderBy('sort')
            ->orderBy('id')
            ->get([
                'id',
                'name',
                'code',
                'type',
                'value',
                'scope',
                'min_amount',
                'max_discount_amount',
                'requires_pin',
                'description',
            ]);

        $productCategoryMap = Product::query()
            ->whereNull('parent_id')
            ->whereNotNull('category_id')
            ->pluck('category_id', 'id');

        $usedCategoryIds = $productCategoryMap->values()->unique()->values();

        $colorMap = PosModernCategoryColor::query()
            ->whereIn('category_id', $usedCategoryIds)
            ->pluck('color', 'category_id');

        $systemCategories = ProductCategory::query()
            ->whereNotNull('parent_id')
            ->whereIn('id', $usedCategoryIds)
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id'])
            ->map(fn (ProductCategory $cat): array => [
                'id'        => $cat->id,
                'name'      => $cat->name,
                'parent_id' => $cat->parent_id,
                'color'     => $colorMap[$cat->id] ?? null,
            ]);

        $hasAttrSettings = Schema::hasTable('pos_modern_attribute_settings');

        $attributeValueMetaQuery = DB::table('products_product_attribute_values as pav')
            ->join('products_attributes as a', 'a.id', '=', 'pav.attribute_id')
            ->join('products_attribute_options as o', 'o.id', '=', 'pav.attribute_option_id');

        if ($hasAttrSettings) {
            $attributeValueMetaQuery->leftJoin('pos_modern_attribute_settings as pmas', 'pmas.attribute_id', '=', 'a.id');
        }

        $attributeValueMeta = $attributeValueMetaQuery
            ->select([
                'pav.id',
                'a.name as attr_name',
                'a.sort as attr_sort',
                'o.name as opt_name',
                'o.sort as opt_sort',
                $hasAttrSettings
                    ? DB::raw('COALESCE(pmas.manual_order, false) as manual_order')
                    : DB::raw('false as manual_order'),
            ])
            ->get()
            ->keyBy('id');

        $user = $requestUser = auth()->user();
        $isAdmin = $user && (
            ! empty($user->is_default)
            || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Admin', 'admin', 'super_admin', 'Super Admin']))
        );

        $defaultCustomer = null;
        if ($settings->default_customer_id && Schema::hasTable('partners_partners')) {
            $row = DB::table('partners_partners')
                ->where('id', $settings->default_customer_id)
                ->first(['id', 'name', 'email', 'phone', 'mobile']);
            if ($row) {
                $defaultCustomer = [
                    'id'     => (int) $row->id,
                    'name'   => $row->name,
                    'email'  => $row->email,
                    'phone'  => $row->phone,
                    'mobile' => $row->mobile,
                ];
            }
        } elseif (Schema::hasTable('partners_partners')) {
            $row = DB::table('partners_partners')
                ->whereRaw('LOWER(name) LIKE ?', ['%cliente sin nombre%'])
                ->first(['id', 'name', 'email', 'phone', 'mobile']);
            if ($row) {
                $defaultCustomer = [
                    'id'     => (int) $row->id,
                    'name'   => $row->name,
                    'email'  => $row->email,
                    'phone'  => $row->phone,
                    'mobile' => $row->mobile,
                ];
            }
        }

        return response()->json([
            'config_id'                => $config->id,
            'current_user_id'          => $user?->id,
            'is_admin'                 => (bool) $isAdmin,
            'default_customer'         => $defaultCustomer,
            'user_default_category_id' => $user && Schema::hasColumn('users', 'pos_default_category_id')
                ? ($user->pos_default_category_id ?: null)
                : null,
            'settings'  => [
                'default_document_mode'           => $settings->default_document_mode,
                'allow_receipt_mode'              => $settings->allow_receipt_mode,
                'allow_invoice_mode'              => $settings->allow_invoice_mode,
                'allow_quotation_mode'            => $settings->allow_quotation_mode,
                'allow_manual_discount'           => $settings->allow_manual_discount,
                'require_pin_for_manual_discount' => $settings->require_pin_for_manual_discount,
                'has_supervisor_pin'              => ! empty($settings->supervisor_pin_hash),
                'receipt_footer_message'          => $settings->receipt_footer_message ?: '¡Gracias por su compra!',
                'receipt_format'                  => $settings->receipt_format ?: '80mm',
                'default_customer_id'             => $settings->default_customer_id,
                'default_payment_method_id'       => $settings->default_payment_method_id,
                'low_stock_threshold'             => (int) ($settings->low_stock_threshold ?? 5),
                'ghost_out_of_stock'              => (bool) ($settings->ghost_out_of_stock ?? true),
                'require_admin_for_refunds'       => (bool) ($settings->require_admin_for_refunds ?? true),
                'require_opening_cash'            => (bool) ($settings->require_opening_cash ?? true),
                'require_closing_cash'            => (bool) ($settings->require_closing_cash ?? true),
            ],
            'discounts'            => $discounts,
            'system_categories'    => $systemCategories,
            'product_category_map' => $productCategoryMap,
            'attribute_value_meta' => $attributeValueMeta,
        ]);
    }

    public function discounts(Request $request): JsonResponse
    {
        $query = PosModernDiscount::query()
            ->currentlyValid()
            ->orderBy('sort')
            ->orderBy('id');

        if ($code = trim((string) $request->query('code', ''))) {
            $query->whereRaw('LOWER(code) = ?', [mb_strtolower($code)]);
        }

        $discounts = $query->get([
            'id',
            'name',
            'code',
            'type',
            'value',
            'scope',
            'min_amount',
            'max_discount_amount',
            'requires_pin',
            'description',
        ]);

        return response()->json([
            'data' => $discounts,
        ]);
    }

    public function updateSettings(Request $request, Config $config): JsonResponse
    {
        if (class_exists(PosAccess::class)) {
            abort_unless(PosAccess::reachesConfig($config), 403);
        }

        $data = $request->validate([
            'default_document_mode'           => ['sometimes', 'in:receipt,invoice,quotation'],
            'allow_receipt_mode'              => ['sometimes', 'boolean'],
            'allow_invoice_mode'              => ['sometimes', 'boolean'],
            'allow_quotation_mode'            => ['sometimes', 'boolean'],
            'allow_manual_discount'           => ['sometimes', 'boolean'],
            'require_pin_for_manual_discount' => ['sometimes', 'boolean'],
            'supervisor_pin'                  => ['nullable', 'string', 'min:4', 'max:12'],
        ]);

        $settings = PosModernSetting::forConfig($config);

        if (array_key_exists('supervisor_pin', $data)) {
            $settings->supervisor_pin_hash = $data['supervisor_pin']
                ? Hash::make($data['supervisor_pin'])
                : null;
            unset($data['supervisor_pin']);
        }

        $settings->fill($data);
        $settings->save();

        return response()->json([
            'data' => [
                'default_document_mode'           => $settings->default_document_mode,
                'allow_receipt_mode'              => $settings->allow_receipt_mode,
                'allow_invoice_mode'              => $settings->allow_invoice_mode,
                'allow_quotation_mode'            => $settings->allow_quotation_mode,
                'allow_manual_discount'           => $settings->allow_manual_discount,
                'require_pin_for_manual_discount' => $settings->require_pin_for_manual_discount,
                'has_supervisor_pin'              => ! empty($settings->supervisor_pin_hash),
                'receipt_footer_message'          => $settings->receipt_footer_message ?: '¡Gracias por su compra!',
                'receipt_format'                  => $settings->receipt_format ?: '80mm',
                'default_customer_id'             => $settings->default_customer_id,
                'default_payment_method_id'       => $settings->default_payment_method_id,
                'low_stock_threshold'             => (int) ($settings->low_stock_threshold ?? 5),
                'ghost_out_of_stock'              => (bool) ($settings->ghost_out_of_stock ?? true),
                'require_admin_for_refunds'       => (bool) ($settings->require_admin_for_refunds ?? true),
                'require_opening_cash'            => (bool) ($settings->require_opening_cash ?? true),
                'require_closing_cash'            => (bool) ($settings->require_closing_cash ?? true),
            ],
        ]);
    }

    public function verifyPin(Request $request, Config $config): JsonResponse
    {
        if (class_exists(PosAccess::class)) {
            abort_unless(PosAccess::reachesConfig($config), 403);
        }

        $data = $request->validate([
            'pin' => ['required', 'string'],
        ]);

        $settings = PosModernSetting::forConfig($config);

        if (empty($settings->supervisor_pin_hash)) {
            return response()->json(['valid' => true]);
        }

        $valid = Hash::check($data['pin'], $settings->supervisor_pin_hash);

        return response()->json(['valid' => $valid], $valid ? 200 : 422);
    }
}
