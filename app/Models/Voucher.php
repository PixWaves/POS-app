<?php

namespace App\Models;

use App\Support\AmountInWords;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'voucher_date',
        'voucher_no',
        'type',
        'ledger_id',
        'payment_account_id',
        'taxable_amount',
        'gst_percent',
        'gst_amount',
        'amount',
        'party_name',
        'receiver_gstin',
        'narration',
        'attachment_path',
        'payment_mode',
        'reference_number',
        'created_by',
        'branch_id',
    ];

    protected $casts = [
        'voucher_date' => 'date',
        'taxable_amount' => 'decimal:2',
        'gst_percent' => 'decimal:2',
        'gst_amount' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function ledger(): BelongsTo
    {
        return $this->belongsTo(AccountLedger::class, 'ledger_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(AccountLedger::class, 'payment_account_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function getAmountInWordsAttribute(): string
    {
        return AmountInWords::convert((float) $this->amount);
    }

    public function getEffectiveTaxableAmountAttribute(): float
    {
        if (!is_null($this->taxable_amount)) {
            return (float) $this->taxable_amount;
        }

        return round(max(0, (float) $this->amount - (float) ($this->gst_amount ?? 0)), 2);
    }

    public function getEffectiveGstAmountAttribute(): float
    {
        return round((float) ($this->gst_amount ?? 0), 2);
    }

    public function getEffectiveGstPercentAttribute(): float
    {
        $taxableAmount = $this->effective_taxable_amount;
        $gstAmount = $this->effective_gst_amount;

        if (!is_null($this->gst_percent)) {
            return (float) $this->gst_percent;
        }

        if ($taxableAmount <= 0 || $gstAmount <= 0) {
            return 0;
        }

        return round(($gstAmount / $taxableAmount) * 100, 2);
    }
}
