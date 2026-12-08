<?php

namespace App\Services;

use App\Models\ProformaInvoice;
use App\Support\DocumentFormInput;
use Carbon\Carbon;

class ProformaConversionService
{
    public function buildInvoicePrefill(ProformaInvoice $proforma, string $taxLabel): array
    {
        if (! $proforma->relationLoaded('items')) {
            $proforma->load('items');
        }

        return [
            'source_proforma_id' => $proforma->id,
            'branch_id' => $proforma->branch_id,
            'dealer_id' => $proforma->dealer_id,
            'document_date' => now()->toDateString(),
            'expiry_date' => $proforma->expiry_date ? Carbon::parse($proforma->expiry_date)->format('Y-m-d') : null,
            'customer_name' => $proforma->customer_name,
            'customer_email' => $proforma->customer_email,
            'customer_phone' => $proforma->customer_phone,
            'customer_gstin' => $proforma->customer_gstin,
            'customer_state' => $proforma->customer_state,
            'customer_pan' => $proforma->customer_pan,
            'marketer_id' => $proforma->marketer_id,
            'marketing_person_id' => $proforma->marketing_person_id,
            'lead_source' => $proforma->lead_source,
            'sales_person_name' => $proforma->marketingPerson?->name ?: $proforma->marketing_person_name,
            'marketing_person_name' => $proforma->marketingPerson?->name ?: $proforma->marketing_person_name,
            'billing_address' => $proforma->billing_address,
            'shipping_address' => $proforma->shipping_address,
            'dispatch_address' => $proforma->dispatch_address,
            'dispatch_from_address' => $proforma->dispatch_from_address,
            'shipping_name' => $proforma->shipping_name,
            'notes' => $proforma->notes,
            'terms' => $proforma->terms,
            'payment_mode' => $proforma->payment_mode ?: 'CREDIT',
            'payment_type' => $proforma->payment_type ?: 'credit',
            'attach_warranty_letter' => (bool) $proforma->attach_warranty_letter,
            'lead_time' => $proforma->lead_time,
            'paid_amount' => (float) ($proforma->paid_amount ?? 0),
            'payment_details' => $proforma->payment_details,
            'bank_name' => $proforma->bank_name,
            'bank_account_name' => $proforma->bank_account_name,
            'bank_account_no' => $proforma->bank_account_no,
            'bank_ifsc' => $proforma->bank_ifsc,
            'upi_id' => $proforma->upi_id,
            'courier_charge' => (float) ($proforma->courier_charge ?? 0),
            'installation_charge' => (float) ($proforma->installation_charge ?? 0),
            'transport_charge' => (float) ($proforma->transport_charge ?? 0),
            'freight_charge' => (float) ($proforma->freight_charge ?? 0),
            'packing_charge' => (float) ($proforma->packing_charge ?? 0),
            'wooden_packing_charge' => (float) ($proforma->wooden_packing_charge ?? 0),
            'cash_discount' => (float) ($proforma->cash_discount ?? 0),
            'tax_label' => $taxLabel,
            'overall_tax_percent' => (float) ($proforma->overall_tax_percent ?? 0),
            'items' => $proforma->items->map(fn ($item): array => [
                'product_id' => $item->product_id,
                'item_name' => $item->item_name,
                'description' => $item->description,
                'hsn_code' => $item->hsn_code,
                'model_number' => $item->model_number,
                'lead_time' => DocumentFormInput::itemLeadTime($item->lead_time),
                'serial_numbers' => $item->serial_numbers,
                'qty' => max(1, (int) $item->qty),
                'unit_name' => $item->unit_name,
                'price_type' => $item->price_type ?: 'listing_price',
                // This is the approved snapshot. It must never be refreshed from products.
                'unit_price' => (float) ($item->unit_price ?? $item->rate ?? 0),
                'discount_percent' => (float) ($item->discount_percent ?? 0),
                'discount_amount' => (float) ($item->discount_amount ?? 0),
                'taxable_value' => (float) ($item->taxable_value ?? 0),
                'tax_type' => $taxLabel,
                'tax_percent' => (float) ($item->tax_percent ?? 0),
            ])->values()->all(),
        ];
    }
}
