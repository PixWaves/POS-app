<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Business extends Model
{
    use HasFactory;

     protected $fillable = [
        'name',
        'code',
        'email',
        'phone',
        'address',
        'status',
        'contact_person',
        'business_type',
        'country',
        'website',
        'gstin',
        'upi_id',
        'pan_no',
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
        'invoice_prefix',
        'invoice_start_number',
        'invoice_due_days',
        'invoice_footer',
        'invoice_terms',
        'show_logo_on_invoice',
        'show_bank_details_on_invoice',
        'show_upi_on_invoice',
        'bank_account_name',
        'bank_name',
        'bank_branch',
        'bank_account_number',
        'bank_ifsc',
        'bank_swift_code',
        'logo',
        'whatsapp_enabled',
        'whatsapp_api_key',
        'whatsapp_phone_number_id',
        'whatsapp_message_id',
        'whatsapp_template_name',
        'whatsapp_template_language',
        'whatsapp_invoice_template',
    ];

    protected $casts = [
        'show_logo_on_invoice' => 'boolean',
        'show_bank_details_on_invoice' => 'boolean',
        'show_upi_on_invoice' => 'boolean',
        'whatsapp_enabled' => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function branches()
    {
    return $this->hasMany(Branch::class);
    }

    public function dealers()
    {
        return $this->hasMany(Dealer::class);
    }

}
