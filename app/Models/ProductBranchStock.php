<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBranchStock extends Model
{
    protected $fillable = [
        'business_id',
        'product_id',
        'branch_id',
        'branch_code_snapshot',
        'opening_qty',
        'opening_value',
        'inward_qty',
        'outward_qty',
        'closing_qty',
        'closing_value',
        'display_qty',
        'spares_qty',
        'updated_by',
        'last_movement_at',
    ];

    protected $casts = [
        'opening_qty' => 'decimal:2',
        'opening_value' => 'decimal:2',
        'inward_qty' => 'decimal:2',
        'outward_qty' => 'decimal:2',
        'closing_qty' => 'decimal:2',
        'closing_value' => 'decimal:2',
        'display_qty' => 'decimal:2',
        'spares_qty' => 'decimal:2',
        'last_movement_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
