<?php

namespace Aureus\PosModern\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Product\Models\Category;

class PosModernCategoryColor extends Model
{
    protected $table = 'pos_modern_category_colors';

    protected $fillable = [
        'category_id',
        'color',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
