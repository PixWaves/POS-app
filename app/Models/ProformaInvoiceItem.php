<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProformaInvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'proforma_invoice_id',
        'product_id',
        'lead_time',
        'serial_numbers',
        'item_name',
        'description',
        'hsn_code',
        'model_number',
        'qty',
        'unit_name',
        'price_type',
        'product_type',
        'mrp_snapshot',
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
        ];
    }

    public function proformaInvoice()
    {
        return $this->belongsTo(ProformaInvoice::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
