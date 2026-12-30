<?php

namespace Aureus\PosModern\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Webkul\Support\Traits\BelongsToCompany;

class PosModernDiscount extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $table = 'pos_modern_discounts';

    protected $fillable = [
        'company_id',
        'name',
        'code',
        'type',
        'value',
        'scope',
        'min_amount',
        'max_discount_amount',
        'requires_pin',
        'is_active',
        'starts_at',
        'ends_at',
        'schedule_days',
        'schedule_start_time',
        'schedule_end_time',
        'description',
        'sort',
    ];

    protected $casts = [
        'value'               => 'decimal:4',
        'min_amount'          => 'decimal:4',
        'max_discount_amount' => 'decimal:4',
        'requires_pin'        => 'boolean',
        'is_active'           => 'boolean',
        'starts_at'           => 'datetime',
        'ends_at'             => 'datetime',
        'schedule_days'       => 'array',
        'sort'                => 'integer',
    ];

    public function scopeCurrentlyValid(Builder $query): Builder
    {
        $now = now();
        $dayIso = (string) $now->dayOfWeekIso; // 1 = Lunes .. 7 = Domingo
        $timeNow = $now->format('H:i');

        return $query
            ->where('is_active', true)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->where(function (Builder $q) use ($dayIso): void {
                $q->whereNull('schedule_days')
                    ->orWhereJsonLength('schedule_days', 0)
                    ->orWhereJsonContains('schedule_days', $dayIso);
            })
            ->where(function (Builder $q) use ($timeNow): void {
                $q->whereNull('schedule_start_time')->orWhere('schedule_start_time', '<=', $timeNow);
            })
            ->where(function (Builder $q) use ($timeNow): void {
                $q->whereNull('schedule_end_time')->orWhere('schedule_end_time', '>=', $timeNow);
            });
    }

    public function calculateDiscount(float $baseAmount): float
    {
        if ($baseAmount <= 0 || $baseAmount < (float) $this->min_amount) {
            return 0.0;
        }

        $discount = $this->type === 'fixed'
            ? (float) $this->value
            : $baseAmount * ((float) $this->value / 100);

        if ($this->max_discount_amount !== null && (float) $this->max_discount_amount > 0) {
            $discount = min($discount, (float) $this->max_discount_amount);
        }

        return round(min($discount, $baseAmount), 4);
    }
}
