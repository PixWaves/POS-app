<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmcContract extends Model
{
    protected $fillable = [
        'business_id',
        'branch_id',
        'customer_id',
        'product_id',
        'contract_no',
        'product_name',
        'model_number',
        'serial_number',
        'start_date',
        'end_date',
        'reminder_days',
        'amount',
        'status',
        'renewed_on',
        'renewed_from_id',
        'coverage_details',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'renewed_on' => 'date',
            'amount' => 'decimal:2',
            'reminder_days' => 'integer',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function renewedFrom()
    {
        return $this->belongsTo(self::class, 'renewed_from_id');
    }
}
