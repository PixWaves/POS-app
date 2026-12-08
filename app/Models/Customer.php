<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'business_id',
        'customer_code',
        'branch_id',
        'name',
        'company_name',
        'email',
        'phone',
        'alternate_phone',
        'sales_person_name',
        'marketing_person_name',
        'gstin',
        'pan',
        'state',
        'tax_type',
        'allotted_price_type',
        'billing_address',
        'shipping_address',
        'opening_balance',
        'opening_balance_type',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'status' => 'boolean',
        'opening_balance' => 'decimal:2',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function invoices()
{
    return $this->hasMany(\App\Models\Invoice::class);
}

public function quotations()
{
    return $this->hasMany(\App\Models\Quotation::class);
}

public function proformaInvoices()
{
    return $this->hasMany(\App\Models\ProformaInvoice::class);
}

public function payments()
{
    return $this->hasMany(\App\Models\InvoicePayment::class);
}

    public function getTotalPurchaseAttribute(): float
    {
        return (float) $this->invoices()->sum('grand_total');
    }

    public function getTotalPaidAttribute(): float
    {
        return (float) $this->invoices()->sum('paid_amount');
    }

    public function getTotalPendingAttribute(): float
    {
        return (float) $this->invoices()->sum('pending_amount');
    }

    public function getInvoiceCountAttribute(): int
    {
        return (int) $this->invoices()->count();
    }
}
