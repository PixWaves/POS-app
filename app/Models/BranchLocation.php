<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BranchLocation extends Model
{
    protected $fillable = [
        'business_id',
        'branch_id',
        'name',
        'location_type',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function stocks()
    {
        return $this->hasMany(InventoryStock::class);
    }
}
