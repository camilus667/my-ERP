<?php

namespace Aureus\PosModern\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\PointOfSale\Models\Order;

class PosModernOrderDetailController extends Controller
{
    protected static function isAdminUser(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if (! empty($user->is_default)) {
            return true;
        }

        return method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['Admin', 'admin', 'super_admin', 'Super Admin']);
    }

    public function sessionOrders(Request $request, int $sessionId): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $isAdmin = static::isAdminUser();
        $userId = Auth::id();

        $query = Order::withoutGlobalScopes()
            ->where('session_id', $sessionId)
            ->with(['partner', 'user', 'creator', 'lines.product', 'payments.paymentMethod'])
            ->whereNot('state', 'canceled')
            ->when(! $isAdmin && $userId, function ($q) use ($userId): void {
                $q->where(function ($sub) use ($userId): void {
                    $sub->where('creator_id', $userId)
                        ->orWhere(function ($fallback) use ($userId): void {
                            $fallback->whereNull('creator_id')->where('user_id', $userId);
                        });
                });
            })
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($m) use ($search): void {
                    $m->where('name', 'like', "%{$search}%")
                        ->orWhere('reference', 'like', "%{$search}%")
                        ->orWhere('receipt_code', 'like', "%{$search}%")
                        ->orWhereHas('partner', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->limit(100);

        $data = $query->get()->map(function (Order $order): array {
            $stateRaw = $order->state instanceof \BackedEnum ? $order->state->value : (string) $order->state;

            return [
                'id'           => $order->id,
                'name'         => $order->name,
                'reference'    => $order->reference,
                'state'        => $stateRaw,
                'created_at'   => $order->created_at?->toIso8601String(),
                'user_id'      => $order->user_id,
                'creator_id'   => $order->creator_id,
                'seller_name'  => $order->creator?->name ?: ($order->user?->name ?: 'POS'),
                'amount_total' => round((float) ($order->amount_total ?? 0), 2),
                'partner'      => $order->partner ? [
                    'id'   => $order->partner->id,
                    'name' => $order->partner->name,
                ] : null,
                'lines'        => $order->lines->map(fn ($l): array => [
                    'id'           => $l->id,
                    'product_id'   => $l->product_id,
                    'product_name' => $l->full_product_name ?: ($l->product?->name ?: 'Producto'),
                    'name'         => $l->full_product_name ?: ($l->product?->name ?: 'Producto'),
                    'qty'          => (float) $l->qty,
                    'price_unit'   => (float) $l->price_unit,
                    'discount'     => (float) ($l->discount ?? 0),
                ])->values(),
                'payments'     => $order->payments->map(fn ($p): array => [
                    'id'                => $p->id,
                    'payment_method_id' => $p->payment_method_id,
                    'payment_method'    => $p->paymentMethod?->name ?: 'Otro',
                    'amount'            => round((float) ($p->amount ?? 0), 2),
                ])->values(),
            ];
        })->values();

        return response()->json([
            'data' => $data,
        ]);
    }

    public function show(int $orderId): JsonResponse
    {
        $order = Order::query()
            ->with([
                'partner',
                'lines.product',
                'payments.paymentMethod',
                'session.config',
                'user',
                'creator',
            ])
            ->findOrFail($orderId);

        $ownerId = $order->creator_id ?: $order->user_id;
        if (! static::isAdminUser() && Auth::id() && (int) $ownerId !== (int) Auth::id()) {
            abort(403, 'No tienes permiso para ver este pedido.');
        }

        $partner = $order->partner;
        $companyName = null;
        if (Schema::hasTable('companies')) {
            $companyName = DB::table('companies')
                ->where('id', $order->company_id ?: null)
                ->value('name')
                ?? DB::table('companies')->orderBy('id')->value('name');
        }

        $lines = $order->lines->map(function ($line): array {
            $product = $line->product;
            $qty = (float) ($line->qty ?? 0);
            $priceUnit = (float) ($line->price_unit ?? 0);
            $discountPct = (float) ($line->discount ?? 0);
            $gross = $qty * $priceUnit;
            $discountAmt = $gross * ($discountPct / 100);
            $subtotal = $gross - $discountAmt;

            return [
                'id'           => $line->id,
                'product_id'   => $line->product_id,
                'code'         => $product?->reference ?: ($product?->barcode ?: '—'),
                'name'         => $line->full_product_name ?: ($line->name ?: ($product?->name ?: 'Producto')),
                'price_unit'   => round($priceUnit, 2),
                'qty'          => $qty,
                'discount_pct' => round($discountPct, 2),
                'discount_amt' => round($discountAmt, 2),
                'subtotal'     => round($subtotal, 2),
            ];
        })->values();

        $payments = $order->payments->map(fn ($p): array => [
            'id'     => $p->id,
            'method' => $p->paymentMethod?->name ?: 'Otro',
            'amount' => round((float) ($p->amount ?? 0), 2),
        ])->values();

        $stateRaw = $order->state instanceof \BackedEnum ? $order->state->value : (string) $order->state;
        $subtotalGross = (float) $lines->sum(fn ($l) => $l['price_unit'] * $l['qty']);
        $totalDiscount = (float) $lines->sum('discount_amt');

        return response()->json([
            'data' => [
                'id'              => $order->id,
                'reference'       => $order->reference ?: $order->name,
                'name'            => $order->name,
                'state'           => $stateRaw,
                'is_to_invoice'   => (bool) ($order->is_to_invoice ?? false),
                'amount_total'    => round((float) ($order->amount_total ?? 0), 2),
                'amount_tax'      => round((float) ($order->amount_tax ?? 0), 2),
                'amount_paid'     => round((float) ($order->amount_paid ?? $payments->sum('amount')), 2),
                'subtotal_gross'  => round($subtotalGross, 2),
                'total_discount'  => round($totalDiscount, 2),
                'note'            => $order->general_note ?? $order->note ?? null,
                'created_at'      => $order->created_at?->toIso8601String(),
                'company_name'    => $companyName,
                'seller_name'     => $order->creator?->name ?: ($order->user?->name ?: 'POS'),
                'seller_email'    => $order->creator?->email ?: $order->user?->email,
                'register_name'   => $order->session?->config?->name ?: 'Punto de Venta',
                'customer'        => [
                    'id'    => $partner?->id,
                    'name'  => $partner?->name ?: 'Cliente Sin Nombre',
                    'email' => $partner?->email,
                    'phone' => $partner?->mobile ?: $partner?->phone,
                    'tax'   => $partner?->tax_id ?? null,
                ],
                'payments'        => $payments,
                'lines'           => $lines,
            ],
        ]);
    }
}
