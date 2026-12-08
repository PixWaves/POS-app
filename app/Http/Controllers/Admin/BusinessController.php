<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBusinessProfileRequest;

class BusinessController extends Controller
{
    public function edit()
    {
        $business = auth()->user()->business;

        abort_if(!$business, 404, 'Business not found.');

        return view('admin.business.profile', compact('business'));
    }

    public function update(UpdateBusinessProfileRequest $request)
    {
        $business = auth()->user()->business;

        abort_if(!$business, 404, 'Business not found.');

        $currencyMap = [
            'INR' => "\u{20B9}",
            'USD' => '$',
            'EUR' => "\u{20AC}",
            'AED' => "\u{062F}.\u{0625}",
            'SAR' => "\u{FDFC}",
        ];

        try {
            $business->update([
                'name' => $request->name,
                'contact_person' => $request->contact_person,
                'business_type' => $request->business_type,
                'country' => $request->country,
                'email' => $request->email,
                'phone' => $request->phone,
                'website' => $request->website,
                'gstin' => $request->gstin,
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
            ]);

            if ($request->hasFile('logo')) {
                $path = $request->file('logo')->store('business-logos', 'public');
                $business->update(['logo' => $path]);
            }

            return redirect()
                ->route('admin.business.profile')
                ->with('success', 'Business profile updated successfully.');
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Business profile update failed: ' . $e->getMessage());
        }
    }
}