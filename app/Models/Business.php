<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Business extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'contact_person',
        'business_type',
        'country',
        'code',
        'email',
        'phone',
        'website',
        'gstin',
        'invoice_prefix',
        'address',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'postal_code',
        'fiscal_year',
        'base_currency',
        'currency_symbol',
        'timezone',
        'language',
        'date_format',
        'date_separator',
        'logo',
        'status',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
