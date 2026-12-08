<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shareholder extends Model
{
    protected $fillable = [
        'business_id',
        'name',
        'phone',
        'email',
        'share_percent',
        'share_amount',
        'profit_allotted_amount',
        'notes',
        'status',
        'created_by',
    ];

    protected $casts = [
        'share_percent' => 'decimal:2',
        'share_amount' => 'decimal:2',
        'profit_allotted_amount' => 'decimal:2',
        'status' => 'boolean',
    ];
}
