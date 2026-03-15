<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Unit extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'name',
        'short_name',
        'status',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
