<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryStock extends Model
{
    protected $fillable = [
        'business_id',
        'branch_id',
        'branch_location_id',
        'product_id',
        'opening_qty',
        'opening_value',
        'inward_qty',
        'outward_qty',
        'closing_qty',
        'closing_value',
        'reorder_level',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function location()
    {
        return $this->belongsTo(BranchLocation::class, 'branch_location_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
