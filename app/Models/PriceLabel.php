<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceLabel extends Model
{
    protected $fillable = [
        'business_id',
        'branch_id',
        'product_id',
        'model_no',
        'mrp',
        'offer_type',
        'offer_value',
        'offer_price',
        'heading',
        'subheading',
        'width_mm',
        'height_mm',
        'print_count',
        'last_printed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'mrp' => 'decimal:2',
            'offer_value' => 'decimal:2',
            'offer_price' => 'decimal:2',
            'width_mm' => 'integer',
            'height_mm' => 'integer',
            'print_count' => 'integer',
            'last_printed_at' => 'datetime',
        ];
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
