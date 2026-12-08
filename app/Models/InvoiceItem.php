<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'product_id',
        'item_name',
        'description',
        'hsn_code',
        'model_number',
        'qty',
        'unit_name',
        'price_type',
        'product_type',
        'mrp_snapshot',
        'purchase_price_snapshot',
        'rate',
        'amount',
        'unit_price',
        'discount_percent',
        'discount_amount',
        'taxable_value',
        'tax_type',
        'tax_percent',
        'tax_amount',
        'line_total',
        'branch_id',
        'shipping_name',
        'lead_time',
        'serial_numbers',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'taxable_value' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'mrp_snapshot' => 'decimal:2',
            'purchase_price_snapshot' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
