<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dealer extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'dealer_code',
        'party_type',
        'business_name',
        'type_of_business',
        'year_established',
        'contact_person',
        'designation',
        'phone',
        'alternate_phone',
        'email',
        'gstin',
        'pan_no',
        'city',
        'state',
        'pin_code',
        'country',
        'billing_address',
        'shipping_address',
        'current_business_activity',
        'existing_brands',
        'monthly_turnover',
        'experience_years',
        'opening_balance',
        'credit_limit',
        'payment_terms_days',
        'bank_name',
        'bank_account_number',
        'bank_ifsc',
        'credit_requirement',
        'application_path',
        'document_checklist',
        'tds_enabled',
        'default_tds_percent',
        'notes',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'credit_limit' => 'decimal:2',
            'payment_terms_days' => 'integer',
            'document_checklist' => 'array',
            'tds_enabled' => 'boolean',
            'default_tds_percent' => 'decimal:2',
            'status' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }
}
