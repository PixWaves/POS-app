<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountLedger extends Model
{
    protected $fillable = [
        'business_id',
        'name',
        'ledger_type',
        'status',
    ];
}
