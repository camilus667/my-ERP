<?php

namespace Aureus\PosModern\Models;

use Illuminate\Database\Eloquent\Model;

class PosModernAttributeSetting extends Model
{
    protected $table = 'pos_modern_attribute_settings';

    protected $fillable = [
        'attribute_id',
        'manual_order',
    ];

    protected $casts = [
        'manual_order' => 'boolean',
    ];
}
