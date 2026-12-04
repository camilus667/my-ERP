<?php

namespace Aureus\SaasManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableColumnDefault extends Model
{
    protected $connection = 'central';

    protected $table = 'saas_table_column_defaults';

    protected $fillable = [
        'tenant_id',
        'table_key',
        'table_label',
        'columns_state',
        'was_reordered',
    ];

    protected $casts = [
        'columns_state' => 'array',
        'was_reordered' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
