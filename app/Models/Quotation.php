<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Quotation extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'quotation_no',
        'quotation_date',
        'expiry_date',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_gstin',
        'customer_state',
        'customer_pan',
        'billing_address',
        'shipping_address',
        'shipping_name',
        'invoice_format',
        'payment_mode',
        'credit_period_days',
        'cash_discount',
        'attach_warranty_letter',
        'subtotal',
        'discount_total',
        'tax_total',
        'round_off',
        'grand_total',
        'amount_in_words',
        'status',
        'notes',
        'terms',
        'bank_name',
        'bank_account_name',
        'bank_account_no',
        'bank_ifsc',
        'upi_id',
        'qr_code_path',
        'authorised_sign_image',
        'tax_label',
        'overall_tax_percent',
        'pdf_path',
        'customer_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quotation_date' => 'date',
            'expiry_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'round_off' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'overall_tax_percent' => 'decimal:2',
            'cash_discount' => 'decimal:2',
            'credit_period_days' => 'integer',
            'attach_warranty_letter' => 'boolean',
        ];
    }

    public function items()
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

      public function customer()
      {
          return $this->belongsTo(Customer::class);
      }
}
