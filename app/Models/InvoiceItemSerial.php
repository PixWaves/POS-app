<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItemSerial extends Model
{
    protected $fillable = [
        'business_id',
        'branch_id',
        'invoice_id',
        'invoice_item_id',
        'product_id',
        'serial_number',
        'serial_number_normalized',
    ];
}
