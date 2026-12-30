<?php

namespace Aureus\PosModern\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\PointOfSale\Models\Order;
use Webkul\Security\Models\User;

class PosModernApprovalRequest extends Model
{
    protected $table = 'pos_modern_approval_requests';

    protected $fillable = [
        'company_id',
        'order_id',
        'requested_by',
        'type',
        'reason',
        'payload',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'payload'     => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
