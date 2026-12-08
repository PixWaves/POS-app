<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeletedInvoice extends Model
{
    protected $fillable = [
        'business_id',
        'branch_id',
        'invoice_type',
        'invoice_id',
        'invoice_number',
        'deleted_by',
        'deletion_reason',
        'invoice_snapshot',
        'product_details',
        'stock_movement_details',
        'restored_stock_details',
        'stock_restored',
        'deleted_on',
    ];

    protected function casts(): array
    {
        return [
            'invoice_snapshot' => 'array',
            'product_details' => 'array',
            'stock_movement_details' => 'array',
            'restored_stock_details' => 'array',
            'stock_restored' => 'boolean',
            'deleted_on' => 'datetime',
        ];
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
