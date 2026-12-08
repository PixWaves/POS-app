<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProformaInvoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'business_id',
        'branch_id',
        'lead_time',
        'customer_id',
        'dealer_id',
        'marketer_id',
        'marketing_person_id',
        'lead_source',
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
        'dispatch_address',
        'dispatch_from_address',
        'shipping_name',
        'invoice_format',
        'payment_type',
        'credit_period_days',
        'attach_warranty_letter',
        'cash_discount',
        'wooden_packing_charge',
        'sales_person_name',
        'marketing_person_name',
        'subtotal',
        'discount_total',
        'tax_total',
        'courier_charge',
        'installation_charge',
        'transport_charge',
        'freight_charge',
        'packing_charge',
        'additional_charges_tax',
        'round_off',
        'grand_total',
        'amount_in_words',
        'status',
        'payment_mode',
        'paid_amount',
        'payment_details',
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
        'deleted_by',
        'deletion_reason',
        'stock_restored_at',
    ];

    protected $casts = [
        'document_date' => 'date',
        'expiry_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'courier_charge' => 'decimal:2',
        'installation_charge' => 'decimal:2',
        'transport_charge' => 'decimal:2',
        'freight_charge' => 'decimal:2',
        'packing_charge' => 'decimal:2',
        'additional_charges_tax' => 'decimal:2',
        'round_off' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'cash_discount' => 'decimal:2',
        'wooden_packing_charge' => 'decimal:2',
        'stock_restored_at' => 'datetime',
        'credit_period_days' => 'integer',
        'attach_warranty_letter' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(ProformaInvoiceItem::class, 'proforma_invoice_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function dealer()
    {
        return $this->belongsTo(Dealer::class);
    }

    public function marketingPerson(): BelongsTo
    {
        return $this->belongsTo(MarketingPerson::class);
    }

    public function warrantyAttachments(): MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'attachable')->orderBy('sort_order')->orderBy('id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editLogs()
    {
        return $this->hasMany(DocumentEditLog::class, 'document_id')
            ->where('document_type', self::class)
            ->latest();
    }

    public function convertedInvoice()
    {
        return $this->hasOne(Invoice::class, 'source_proforma_id');
    }
}
