<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'business_id',
        'product_id',
        'branch_id',
        'from_branch_id',
        'to_branch_id',
        'movement_date',
        'movement_at',
        'movement_type',
        'qty',
        'balance_qty',
        'unit_cost',
        'amount',
        'reference_type',
        'reference_id',
        'notes',
        'meta',
        'created_by',
        'performed_by',
    ];

    protected $casts = [
        'movement_date' => 'date',
        'movement_at' => 'datetime',
        'qty' => 'decimal:2',
        'balance_qty' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'amount' => 'decimal:2',
        'meta' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
