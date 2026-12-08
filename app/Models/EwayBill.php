<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EwayBill extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'pending' => 'Pending',
        'generated' => 'Generated',
        'failed' => 'Failed',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'business_id', 'branch_id', 'invoice_id', 'customer_id', 'document_no',
        'document_date', 'status', 'customer_name', 'customer_phone', 'customer_gstin',
        'billing_address', 'shipping_address', 'dispatch_address', 'transport_mode',
        'to_place', 'to_state', 'to_state_code', 'to_pincode',
        'transporter_name', 'transporter_id', 'transport_document_no',
        'transport_document_date', 'vehicle_no', 'vehicle_type', 'distance_km',
        'subtotal', 'tax_total', 'invoice_value', 'eway_bill_no', 'generated_at',
        'valid_until', 'gateway_error', 'gateway_response', 'submission_key', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'transport_document_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'invoice_value' => 'decimal:2',
            'generated_at' => 'datetime',
            'valid_until' => 'datetime',
            'gateway_response' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(EwayBillItem::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
