<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyLoan extends Model
{
    protected $fillable = [
        'business_id',
        'lender_name',
        'loan_amount',
        'interest_percent',
        'monthly_interest_amount',
        'total_interest_paid',
        'start_date',
        'notes',
        'status',
        'created_by',
    ];

    protected $casts = [
        'loan_amount' => 'decimal:2',
        'interest_percent' => 'decimal:2',
        'monthly_interest_amount' => 'decimal:2',
        'total_interest_paid' => 'decimal:2',
        'start_date' => 'date',
        'status' => 'boolean',
    ];
}
