<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = [
        'business_id',
        'name',
        'code',
        'branch_type',
        'contact_person',
        'phone',
        'email',
        'gstin',
        'state',
        'city',
        'address',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'branch_user')
            ->withPivot(['business_id', 'is_primary'])
            ->withTimestamps();
    }

    public function locations()
    {
        return $this->hasMany(BranchLocation::class);
    }

    public function stocks()
    {
        return $this->hasMany(InventoryStock::class);
    }

    public function stockTransfersFrom()
{
    return $this->hasMany(\App\Models\StockTransfer::class, 'from_branch_id');
}

public function stockTransfersTo()
{
    return $this->hasMany(\App\Models\StockTransfer::class, 'to_branch_id');
}

public function stockMovements()
{
    return $this->hasMany(\App\Models\StockMovement::class);
}
}
