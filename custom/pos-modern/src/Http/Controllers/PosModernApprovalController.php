<?php

namespace Aureus\PosModern\Http\Controllers;

use Aureus\PosModern\Models\PosModernApprovalRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Webkul\PointOfSale\Models\Order;

class PosModernApprovalController extends Controller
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

    public function index(): JsonResponse
    {
        $query = PosModernApprovalRequest::query()
            ->with(['order:id,reference,name,amount_total', 'requester:id,name', 'reviewer:id,name'])
            ->latest('id')
            ->limit(100);

        if (! static::isAdminUser() && Auth::id()) {
            $query->where('requested_by', Auth::id());
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer'],
            'type'     => ['required', 'in:refund,cancel'],
            'reason'   => ['nullable', 'string', 'max:500'],
            'payload'  => ['nullable', 'array'],
        ]);

        $order = Order::query()->find($data['order_id']);
        $companyId = $order?->company_id ?? Auth::user()?->default_company_id;

        $approval = PosModernApprovalRequest::query()->create([
            'company_id'   => $companyId,
            'order_id'     => $data['order_id'],
            'requested_by' => Auth::id(),
            'type'         => $data['type'],
            'reason'       => $data['reason'] ?? null,
            'payload'      => $data['payload'] ?? null,
            'status'       => 'pending',
        ]);

        return response()->json([
            'data' => $approval,
        ], 201);
    }
}
