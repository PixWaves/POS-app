<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryChallan extends Model
{
    use HasFactory;

    public const STATUSES = [
        'draft' => 'Draft',
        'issued' => 'Issued',
        'in_transit' => 'In Transit',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public const PURPOSES = [
        'job_work' => 'Job Work',
        'supply_on_approval' => 'Supply on Approval',
        'sale_or_return' => 'Sale or Return',
        'sample' => 'Sample / Demo',
        'repair' => 'Repair / Service',
        'stock_transfer' => 'Stock Transfer',
        'other' => 'Other',
    ];

    protected $fillable = [
        'business_id',
        'branch_id',
        'customer_id',
        'invoice_id',
        'challan_no',
        'challan_date',
        'purpose',
        'status',
        'recipient_name',
        'recipient_phone',
        'recipient_gstin',
        'billing_address',
        'shipping_address',
        'dispatch_address',
        'delivery_address',
        'to_place',
        'to_state',
        'to_state_code',
        'to_pincode',
        'transport_mode',
        'transporter_name',
        'transporter_id',
        'transport_document_no',
        'transport_document_date',
        'vehicle_no',
        'vehicle_type',
        'distance_km',
        'subtotal',
        'tax_total',
        'grand_total',
        'notes',
        'terms',
        'eway_bill_required',
        'eway_status',
        'eway_bill_no',
        'eway_generated_at',
        'eway_valid_until',
        'eway_error',
        'eway_response',
        'submission_key',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'challan_date' => 'date',
            'transport_document_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'eway_bill_required' => 'boolean',
            'eway_generated_at' => 'datetime',
            'eway_valid_until' => 'datetime',
            'eway_response' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryChallanItem::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
