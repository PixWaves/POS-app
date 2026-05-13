<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'product_id',
        'branch_id',
        'movement_date',
        'movement_type',
        'qty',
        'unit_cost',
        'amount',
        'reference_type',
        'reference_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'movement_date' => 'date',
        'qty' => 'float',
        'unit_cost' => 'float',
        'amount' => 'float',
    ];
}
