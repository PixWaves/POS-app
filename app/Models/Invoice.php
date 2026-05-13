<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'customer_id',
        'dealer_id',
        'source_proforma_id',
        'submission_key',
        'document_no',
        'document_date',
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
        'subtotal',
        'discount_total',
        'tax_total',
        'courier_charge',
        'round_off',
        'grand_total',
        'paid_amount',
        'pending_amount',
        'amount_in_words',
        'status',
        'current_stock',
        'reference_type',
        'reference_id',
        'movement_type',
        'balance_qty',
        'payment_status',
        'payment_mode',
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
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'expiry_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'courier_charge' => 'decimal:2',
            'round_off' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'pending_amount' => 'decimal:2',
            'overall_tax_percent' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function dealer(): BelongsTo
    {
        return $this->belongsTo(Dealer::class);
    }

    public function sourceProforma(): BelongsTo
    {
        return $this->belongsTo(ProformaInvoice::class, 'source_proforma_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
