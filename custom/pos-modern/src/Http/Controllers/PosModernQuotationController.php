<?php

namespace Aureus\PosModern\Http\Controllers;

use Aureus\PosModern\Models\PosModernDiscount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Webkul\Partner\Models\Partner;
use Webkul\PointOfSale\Models\Config;
use Webkul\PointOfSale\Support\PosAccess;
use Webkul\Product\Models\Product;
use Webkul\Sale\Enums\OrderState;
use Webkul\Sale\Facades\SaleOrder;
use Webkul\Sale\Models\Order;
use Webkul\Sale\Models\OrderLine;

class PosModernQuotationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $limit = min(max((int) $request->query('limit', 30), 1), 100);

        $query = Order::query()
            ->with(['partner:id,name,email,phone,mobile'])
            ->whereIn('state', [OrderState::DRAFT->value, OrderState::SENT->value])
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('partner', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->limit($limit)->get()->map(fn (Order $order): array => [
            'id'            => $order->id,
            'name'          => $order->name,
            'state'         => $order->state?->value ?? (string) $order->state,
            'date_order'    => optional($order->date_order)->toDateString() ?? (string) $order->date_order,
            'validity_date' => optional($order->validity_date)->toDateString(),
            'amount_total'  => (float) $order->amount_total,
            'partner'       => $order->partner ? [
                'id'    => $order->partner->id,
                'name'  => $order->partner->name,
                'phone' => $order->partner->mobile ?: $order->partner->phone,
            ] : null,
        ]);

        return response()->json(['data' => $orders]);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['partner:id,name,email,phone,mobile', 'lines']);

        return response()->json([
            'data' => [
                'id'             => $order->id,
                'name'           => $order->name,
                'state'          => $order->state?->value ?? (string) $order->state,
                'partner_id'     => $order->partner_id,
                'partner_name'   => $order->partner?->name,
                'validity_date'  => optional($order->validity_date)->toDateString(),
                'note'           => $order->note,
                'amount_untaxed' => (float) $order->amount_untaxed,
                'amount_tax'     => (float) $order->amount_tax,
                'amount_total'   => (float) $order->amount_total,
                'lines'          => $order->lines->map(fn (OrderLine $line): array => [
                    'id'              => $line->id,
                    'product_id'      => $line->product_id,
                    'name'            => $line->name,
                    'qty'             => (float) $line->product_uom_qty,
                    'uom_id'          => $line->product_uom_id,
                    'price_unit'      => (float) $line->price_unit,
                    'discount'        => (float) ($line->discount ?? 0),
                    'price_subtotal'  => (float) $line->price_subtotal,
                    'price_tax'       => (float) $line->price_tax,
                    'price_total'     => (float) $line->price_total,
                ])->values(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'config_id'           => ['required', 'integer', 'exists:pos_configs,id'],
            'partner_id'          => ['required', 'integer', 'exists:partners_partners,id'],
            'validity_date'       => ['nullable', 'date'],
            'note'                => ['nullable', 'string', 'max:2000'],
            'discount_id'         => ['nullable', 'integer', 'exists:pos_modern_discounts,id'],
            'manual_discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines'               => ['required', 'array', 'min:1'],
            'lines.*.product_id'  => ['required', 'integer', 'exists:products_products,id'],
            'lines.*.qty'         => ['required', 'numeric', 'gt:0'],
            'lines.*.price_unit'  => ['nullable', 'numeric', 'min:0'],
            'lines.*.discount'    => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.uom_id'      => ['nullable', 'integer', 'exists:unit_of_measures,id'],
        ]);

        $config = Config::query()->findOrFail($data['config_id']);

        if (class_exists(PosAccess::class)) {
            abort_unless(PosAccess::reachesConfig($config), 403);
        }

        $partner = Partner::query()->findOrFail($data['partner_id']);

        $presetDiscount = ! empty($data['discount_id'])
            ? PosModernDiscount::query()->currentlyValid()->find($data['discount_id'])
            : null;

        $order = DB::transaction(function () use ($data, $config, $partner, $presetDiscount): Order {
            $userId = Auth::id();
            $companyId = $config->company_id;
            $currencyId = $config->currency_id;

            $grossSubtotal = 0.0;
            $preparedLines = [];

            foreach ($data['lines'] as $index => $lineInput) {
                $product = Product::query()->findOrFail($lineInput['product_id']);
                $qty = (float) $lineInput['qty'];
                $priceUnit = isset($lineInput['price_unit'])
                    ? (float) $lineInput['price_unit']
                    : (float) ($product->price ?? 0);
                $lineDiscount = (float) ($lineInput['discount'] ?? 0);

                $grossSubtotal += ($qty * $priceUnit) * (1 - ($lineDiscount / 100));

                $preparedLines[] = [
                    'sort'         => $index + 1,
                    'product'      => $product,
                    'qty'          => $qty,
                    'price_unit'   => $priceUnit,
                    'discount'     => $lineDiscount,
                    'uom_id'       => $lineInput['uom_id'] ?? $product->uom_id,
                ];
            }

            // Convert preset cart-level discount into effective percentage when applicable
            $extraPct = (float) ($data['manual_discount_pct'] ?? 0);
            if ($presetDiscount && $grossSubtotal > 0) {
                $discountAmount = $presetDiscount->calculateDiscount($grossSubtotal);
                if ($discountAmount > 0) {
                    $extraPct = round(($discountAmount / $grossSubtotal) * 100, 4);
                }
            }

            $order = Order::query()->create([
                'company_id'          => $companyId,
                'partner_id'          => $partner->id,
                'partner_invoice_id'  => $partner->id,
                'partner_shipping_id' => $partner->id,
                'currency_id'         => $currencyId,
                'warehouse_id'        => $config->warehouse_id,
                'price_list_id'       => $config->price_list_id,
                'user_id'             => $userId,
                'creator_id'          => $userId,
                'name'                => 'POS-COT-' . now()->format('ymdHis'),
                'origin'              => 'POS: ' . $config->name,
                'state'               => OrderState::DRAFT,
                'date_order'          => now()->toDateString(),
                'validity_date'       => $data['validity_date'] ?? now()->addDays(15)->toDateString(),
                'note'                => $data['note'] ?? ($presetDiscount ? "Descuento aplicado: {$presetDiscount->name}" : null),
            ]);

            foreach ($preparedLines as $item) {
                $effectiveDiscount = min(100.0, max(0.0, $item['discount'] > 0 ? $item['discount'] : $extraPct));
                $lineSubtotal = round($item['qty'] * $item['price_unit'] * (1 - $effectiveDiscount / 100), 4);

                OrderLine::query()->create([
                    'sort'             => $item['sort'],
                    'order_id'         => $order->id,
                    'company_id'       => $companyId,
                    'currency_id'      => $currencyId,
                    'order_partner_id' => $partner->id,
                    'salesman_id'      => $userId,
                    'creator_id'       => $userId,
                    'product_id'       => $item['product']->id,
                    'product_uom_id'   => $item['uom_id'],
                    'state'            => OrderState::DRAFT->value,
                    'name'             => $item['product']->name,
                    'product_uom_qty'  => $item['qty'],
                    'product_qty'      => $item['qty'],
                    'price_unit'       => $item['price_unit'],
                    'discount'         => $effectiveDiscount,
                    'price_subtotal'   => $lineSubtotal,
                    'price_total'      => $lineSubtotal,
                    'price_tax'        => 0,
                    'customer_lead'    => 0,
                ]);
            }

            if (class_exists(SaleOrder::class)) {
                $order = SaleOrder::computeSaleOrder($order->fresh('lines'));
            }

            return $order->fresh(['partner', 'lines']);
        });

        return response()->json([
            'data' => [
                'id'             => $order->id,
                'name'           => $order->name,
                'state'          => $order->state?->value ?? (string) $order->state,
                'partner_id'     => $order->partner_id,
                'partner_name'   => $order->partner?->name,
                'validity_date'  => optional($order->validity_date)->toDateString(),
                'amount_untaxed' => (float) $order->amount_untaxed,
                'amount_tax'     => (float) $order->amount_tax,
                'amount_total'   => (float) $order->amount_total,
                'lines_count'    => $order->lines->count(),
            ],
        ], 201);
    }
}
