<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
        'invoice_print_type',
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
        'warranty_letter_path',
        'whatsapp_enabled',
        'whatsapp_api_key',
        'whatsapp_phone_number_id',
        'whatsapp_message_id',
        'whatsapp_template_name',
        'whatsapp_template_language',
        'whatsapp_invoice_template',
        'eway_enabled',
        'eway_base_url',
        'eway_generate_path',
        'eway_api_key',
        'eway_client_id',
        'eway_client_secret',
        'eway_auth_token',
        'eway_gstin',
        'eway_state_code',
        'eway_pincode',
        'eway_timeout',
    ];

    protected $casts = [
        'show_logo_on_invoice' => 'boolean',
        'show_bank_details_on_invoice' => 'boolean',
        'show_upi_on_invoice' => 'boolean',
        'whatsapp_enabled' => 'boolean',
        'eway_enabled' => 'boolean',
        'eway_api_key' => 'encrypted',
        'eway_client_id' => 'encrypted',
        'eway_client_secret' => 'encrypted',
        'eway_auth_token' => 'encrypted',
        'eway_timeout' => 'integer',
    ];

    public function getCurrencySymbolAttribute($value)
    {
        $currencyMap = [
            'INR' => "\u{20B9}",
            'USD' => '$',
            'EUR' => "\u{20AC}",
            'AED' => "\u{062F}.\u{0625}",
            'SAR' => "\u{FDFC}",
        ];

        $badRupeeSymbols = [
            "\xC3\xA2\xE2\x80\x9A\xC2\xB9",
            "\xC3\x83\xC2\xA2\xC3\xA2\xE2\x82\xAC\xC5\xA1\xC3\x82\xC2\xB9",
        ];

        if (blank($value) || in_array($value, $badRupeeSymbols, true)) {
            return $currencyMap[$this->base_currency] ?? $currencyMap['INR'];
        }

        return $value;
    }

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

    public function deliveryChallans()
    {
        return $this->hasMany(DeliveryChallan::class);
    }

    public function ewayBills()
    {
        return $this->hasMany(EwayBill::class);
    }
}
