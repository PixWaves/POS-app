<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EwayBillItem extends Model
{
    protected $fillable = [
        'eway_bill_id', 'invoice_item_id', 'product_id', 'is_manual', 'item_name',
        'description', 'hsn_code', 'qty', 'unit_name', 'unit_price', 'taxable_value',
        'tax_percent', 'tax_amount', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'is_manual' => 'boolean',
            'qty' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'taxable_value' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function ewayBill(): BelongsTo
    {
        return $this->belongsTo(EwayBill::class);
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
