<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBusinessProfileRequest;
use App\Services\EwayBillService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class BusinessProfileController extends Controller
{
    public function edit()
    {
        $business = auth()->user()->business;

        abort_if(! $business, 404, 'Business not found.');

        return view('admin.business.profile', [
            'business' => $business,
            'ewayConfigurationIssues' => app(EwayBillService::class)->configurationIssues($business),
        ]);
    }

    public function testEwayConnection(EwayBillService $service): RedirectResponse
    {
        $business = auth()->user()->business;

        abort_if(! $business, 404, 'Business not found.');

        try {
            $result = $service->testConnection($business);

            return back()->with('success', $result['message']);
        } catch (RuntimeException $exception) {
            return back()->with('error', 'E-Way Bill API test failed: '.$exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'E-Way Bill API test failed unexpectedly. Verify the saved configuration and try again.');
        }
    }

    public function update(UpdateBusinessProfileRequest $request)
    {
        $business = auth()->user()->business;

        abort_if(! $business, 404, 'Business not found.');

        $currencyMap = [
            'INR' => "\u{20B9}",
            'USD' => '$',
            'EUR' => "\u{20AC}",
            'AED' => "\u{062F}.\u{0625}",
            'SAR' => "\u{FDFC}",
        ];

        try {
            $data = [
                'name' => $request->name,
                'contact_person' => $request->contact_person,
                'business_type' => $request->business_type,
                'country' => $request->country,
                'email' => $request->email,
                'phone' => $request->phone,
                'website' => $request->website,
                'gstin' => $request->gstin,
                'upi_id' => $request->upi_id,
                'pan_no' => $request->pan_no,
                'address_line_1' => $request->address_line_1,
                'address_line_2' => $request->address_line_2,
                'city' => $request->city,
                'state' => $request->state,
                'postal_code' => $request->postal_code,
                'fiscal_year' => $request->fiscal_year,
                'base_currency' => $request->base_currency,
                'currency_symbol' => $currencyMap[$request->base_currency] ?? '',
                'timezone' => $request->timezone,
                'language' => $request->language,
                'date_format' => $request->date_format,
                'date_separator' => $request->date_separator,

                'invoice_prefix' => $request->invoice_prefix,
                'invoice_start_number' => $request->invoice_start_number ?? 1,
                'invoice_due_days' => $request->invoice_due_days ?? 0,
                'invoice_print_type' => $request->invoice_print_type,
                'invoice_footer' => $request->invoice_footer,
                'invoice_terms' => $request->invoice_terms,

                'show_logo_on_invoice' => $request->boolean('show_logo_on_invoice'),
                'show_bank_details_on_invoice' => $request->boolean('show_bank_details_on_invoice'),
                'show_upi_on_invoice' => $request->boolean('show_upi_on_invoice'),

                'bank_account_name' => $request->bank_account_name,
                'bank_name' => $request->bank_name,
                'bank_branch' => $request->bank_branch,
                'bank_account_number' => $request->bank_account_number,
                'bank_ifsc' => $request->bank_ifsc,
                'bank_swift_code' => $request->bank_swift_code,
                'whatsapp_enabled' => $request->boolean('whatsapp_enabled'),
                'whatsapp_api_key' => $request->whatsapp_api_key,
                'whatsapp_phone_number_id' => $request->whatsapp_phone_number_id,
                'whatsapp_message_id' => $request->whatsapp_message_id,
                'whatsapp_template_name' => $request->whatsapp_template_name,
                'whatsapp_template_language' => $request->whatsapp_template_language,
                'whatsapp_invoice_template' => $request->whatsapp_invoice_template,
                'eway_enabled' => $request->boolean('eway_enabled'),
                'eway_base_url' => $request->eway_base_url,
                'eway_generate_path' => $request->eway_generate_path ?: '/eway-bills',
                'eway_gstin' => strtoupper((string) $request->eway_gstin) ?: null,
                'eway_state_code' => $request->eway_state_code,
                'eway_pincode' => $request->eway_pincode,
                'eway_timeout' => $request->eway_timeout ?: 30,
            ];

            foreach (['eway_api_key', 'eway_client_id', 'eway_client_secret', 'eway_auth_token'] as $secretField) {
                if ($request->filled($secretField)) {
                    $data[$secretField] = $request->input($secretField);
                }
            }

            $existingColumns = array_flip(Schema::getColumnListing($business->getTable()));
            $data = array_intersect_key($data, $existingColumns);

            if ($request->hasFile('logo') && isset($existingColumns['logo'])) {
                if ($business->logo && Storage::disk('public')->exists($business->logo)) {
                    Storage::disk('public')->delete($business->logo);
                }

                $data['logo'] = $request->file('logo')->store('business-logos', 'public');
            }

            if ($request->hasFile('warranty_letter') && isset($existingColumns['warranty_letter_path'])) {
                if ($business->warranty_letter_path && Storage::disk('public')->exists($business->warranty_letter_path)) {
                    Storage::disk('public')->delete($business->warranty_letter_path);
                }

                $data['warranty_letter_path'] = $request->file('warranty_letter')->store('warranty-letters', 'public');
            }

            $business->update($data);

            return redirect()
                ->route('admin.business.profile')
                ->with('success', 'Business profile updated successfully.');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Business profile update failed: '.$e->getMessage());
        }
    }
}
