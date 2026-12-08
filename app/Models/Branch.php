<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = [
        'business_id',
        'name',
        'code',
        'invoice_prefix',
        'invoice_start_number',
        'proforma_prefix',
        'proforma_start_number',
        'branch_type',
        'contact_person',
        'phone',
        'email',
        'gstin',
        'logo_path',
        'state',
        'city',
        'address',
        'invoice_footer',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'invoice_start_number' => 'integer',
        'proforma_start_number' => 'integer',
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
