<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductBranchStock extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'product_id',
        'branch_id',
        'opening_qty',
        'opening_value',
        'inward_qty',
        'outward_qty',
        'closing_qty',
        'closing_value',
        'display_qty',
        'spares_qty',
    ];

    protected $casts = [
        'opening_qty' => 'float',
        'opening_value' => 'float',
        'inward_qty' => 'float',
        'outward_qty' => 'float',
        'closing_qty' => 'float',
        'closing_value' => 'float',
        'display_qty' => 'float',
        'spares_qty' => 'float',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
