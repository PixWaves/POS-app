<?php

namespace App\Models;

use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;
    use HasRoles;

    protected $fillable = [
        'business_id',
        'name',
        'username',
        'email',
        'phone',
        'password',
        'designation',
        'address',
        'city',
        'state',
        'pincode',
        'status',
        'can_login',
        'email_verified_at',
        'last_login_at',
        'created_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'boolean',
            'can_login' => 'boolean',
        ];
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('Admin');
    }

    public function isBilling(): bool
    {
        return $this->hasRole('Billing');
    }



public function defaultBranch()
{
    return $this->belongsTo(Branch::class, 'default_branch_id');
}

public function branches()
{
    return $this->belongsToMany(Branch::class, 'branch_user')
        ->withPivot(['business_id', 'is_primary'])
        ->withTimestamps();
}

public function hasBusinessWideBranchAccess(): bool
{
    return $this->hasAnyRole(['Admin', 'Directors', 'Accounts', 'Auditor']);
}

public function hasBranchAccess($branchId): bool
{
    if ($this->hasRole('Super Admin')) {
        return true;
    }

    if ($this->hasBusinessWideBranchAccess()) {
        return true;
    }

    return $this->branches()->where('branches.id', $branchId)->exists();
}

public function createdStockTransfers()
{
    return $this->hasMany(\App\Models\StockTransfer::class, 'created_by');
}

public function performedStockMovements()
{
    return $this->hasMany(\App\Models\StockMovement::class, 'performed_by');
}

}
