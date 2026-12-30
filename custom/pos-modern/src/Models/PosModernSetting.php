<?php

namespace Aureus\PosModern\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\PointOfSale\Models\Config;
use Webkul\Support\Traits\BelongsToCompany;

class PosModernSetting extends Model
{
    use BelongsToCompany;

    protected $table = 'pos_modern_settings';

    protected $fillable = [
        'company_id',
        'config_id',
        'default_document_mode',
        'allow_receipt_mode',
        'allow_invoice_mode',
        'allow_quotation_mode',
        'allow_manual_discount',
        'require_pin_for_manual_discount',
        'supervisor_pin_hash',
        'receipt_footer_message',
        'receipt_format',
        'default_customer_id',
        'default_payment_method_id',
        'low_stock_threshold',
        'ghost_out_of_stock',
        'require_admin_for_refunds',
        'require_opening_cash',
        'require_closing_cash',
    ];

    protected $casts = [
        'allow_receipt_mode'              => 'boolean',
        'allow_invoice_mode'              => 'boolean',
        'allow_quotation_mode'            => 'boolean',
        'allow_manual_discount'           => 'boolean',
        'require_pin_for_manual_discount' => 'boolean',
        'low_stock_threshold'             => 'integer',
        'ghost_out_of_stock'              => 'boolean',
        'require_admin_for_refunds'       => 'boolean',
        'require_opening_cash'            => 'boolean',
        'require_closing_cash'            => 'boolean',
    ];

    protected $hidden = [
        'supervisor_pin_hash',
    ];

    public function config(): BelongsTo
    {
        return $this->belongsTo(Config::class, 'config_id');
    }

    public static function forConfig(Config $config): self
    {
        return static::query()->firstOrCreate(
            ['config_id' => $config->id],
            [
                'company_id'                      => $config->company_id,
                'default_document_mode'           => 'receipt',
                'allow_receipt_mode'              => true,
                'allow_invoice_mode'              => true,
                'allow_quotation_mode'            => true,
                'allow_manual_discount'           => true,
                'require_pin_for_manual_discount' => false,
            ]
        );
    }
}
