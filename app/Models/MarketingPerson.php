<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketingPerson extends Model
{
    protected $fillable = [
        'business_id',
        'name',
        'mobile',
        'email',
        'employee_id',
        'team',
        'address',
        'status',
        'joining_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'joining_date' => 'date',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
