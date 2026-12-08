<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'branch_id',
        'customer_id',
        'dealer_id',
        'marketer_id',
        'marketing_person_id',
        'lead_source',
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
        'dispatch_address',
        'dispatch_from_address',
        'shipping_name',
        'invoice_format',
        'payment_type',
        'credit_period_days',
        'attach_warranty_letter',
        'lead_time',
        'cash_discount',
        'wooden_packing_charge',
        'sales_person_name',
        'marketing_person_name',
        'subtotal',
        'discount_total',
        'tax_total',
        'tds_percent',
        'tds_amount',
        'courier_charge',
        'installation_charge',
        'transport_charge',
        'freight_charge',
        'packing_charge',
        'additional_charges_tax',
        'round_off',
        'grand_total',
        'paid_amount',
        'advance_applied_amount',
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

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'expiry_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'tds_percent' => 'decimal:2',
            'tds_amount' => 'decimal:2',
            'courier_charge' => 'decimal:2',
            'installation_charge' => 'decimal:2',
            'transport_charge' => 'decimal:2',
            'freight_charge' => 'decimal:2',
            'packing_charge' => 'decimal:2',
            'cash_discount' => 'decimal:2',
            'wooden_packing_charge' => 'decimal:2',
            'additional_charges_tax' => 'decimal:2',
            'round_off' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'advance_applied_amount' => 'decimal:2',
            'pending_amount' => 'decimal:2',
            'overall_tax_percent' => 'decimal:2',
            'credit_period_days' => 'integer',
            'attach_warranty_letter' => 'boolean',
            'stock_restored_at' => 'datetime',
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

    public function collectionFollowups(): HasMany
    {
        return $this->hasMany(InvoiceCollectionFollowup::class)->latest('contacted_at');
    }

    public function latestCollectionFollowup()
    {
        return $this->hasOne(InvoiceCollectionFollowup::class)->latestOfMany();
    }

    /**
     * Credit due date is always based on the saved invoice date and credit period.
     */
    public function getDueDateAttribute(): ?Carbon
    {
        if (strtoupper((string) $this->payment_mode) !== 'CREDIT'
            || ! $this->document_date
            || (int) $this->credit_period_days <= 0) {
            return null;
        }

        return $this->document_date->copy()->addDays((int) $this->credit_period_days);
    }

    public function deliveryChallans(): HasMany
    {
        return $this->hasMany(DeliveryChallan::class);
    }

    public function ewayBills(): HasMany
    {
        return $this->hasMany(EwayBill::class);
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

    public function marketingPerson(): BelongsTo
    {
        return $this->belongsTo(MarketingPerson::class);
    }

    public function sourceProforma(): BelongsTo
    {
        return $this->belongsTo(ProformaInvoice::class, 'source_proforma_id');
    }

    public function warrantyAttachments(): MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'attachable')->orderBy('sort_order')->orderBy('id');
    }

    public function editLogs(): HasMany
    {
        return $this->hasMany(DocumentEditLog::class, 'document_id')
            ->where('document_type', self::class)
            ->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
