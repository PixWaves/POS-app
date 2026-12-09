@extends('layouts.layoutmaster')

@section('title', 'Business Profile')

@section('content')
  @php
    $currencySymbol = $business->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
  @endphp
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="row g-4">
      <div class="col-12">
        <div class="card shadow-sm">
          <div class="card-header border-bottom">
            <h4 class="mb-1">Business Profile</h4>
            <p class="text-muted mb-0">
              Manage business details, logo, currency, bank details, GST, UPI, and invoice settings.
            </p>
          </div>

          <form action="{{ route('admin.business.profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="card-body">
              @if (session('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                  {{ session('success') }}
                  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
              @endif

              @if (session('error'))
                <div class="alert alert-danger alert-dismissible" role="alert">
                  {{ session('error') }}
                  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
              @endif

              <div class="row g-4">
                <div class="col-12">
                  <h5 class="mb-3">Basic Details</h5>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Business Name <span class="text-danger">*</span></label>
                  <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name', $business->name) }}">
                  @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <div class="col-md-6">
                  <label class="form-label">Contact Person</label>
                  <input type="text" name="contact_person" class="form-control"
                    value="{{ old('contact_person', $business->contact_person) }}">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Business Type</label>
                  <input type="text" name="business_type" class="form-control"
                    value="{{ old('business_type', $business->business_type) }}">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Email <span class="text-danger">*</span></label>
                  <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                    value="{{ old('email', $business->email) }}">
                  @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <div class="col-md-4">
                  <label class="form-label">Phone</label>
                  <input type="text" name="phone" class="form-control" value="{{ old('phone', $business->phone) }}">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Website</label>
                  <input type="text" name="website" class="form-control"
                    value="{{ old('website', $business->website) }}">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Country</label>
                  <input type="text" name="country" class="form-control"
                    value="{{ old('country', $business->country) }}">
                </div>

                <div class="col-md-4">
                  <label class="form-label">GST No / GSTIN</label>
                  <input type="text" name="gstin" class="form-control" value="{{ old('gstin', $business->gstin) }}">
                </div>

                <div class="col-md-6">
                  <label class="form-label">UPI ID</label>
                  <input type="text" name="upi_id" class="form-control"
                    value="{{ old('upi_id', $business->upi_id) }}">
                </div>

                <div class="col-md-6">
                  <label class="form-label">PAN No</label>
                  <input type="text" name="pan_no" class="form-control"
                    value="{{ old('pan_no', $business->pan_no) }}">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Address Line 1</label>
                  <input type="text" name="address_line_1" class="form-control"
                    value="{{ old('address_line_1', $business->address_line_1) }}">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Address Line 2</label>
                  <input type="text" name="address_line_2" class="form-control"
                    value="{{ old('address_line_2', $business->address_line_2) }}">
                </div>

                <div class="col-md-3">
                  <label class="form-label">City</label>
                  <input type="text" name="city" class="form-control"
                    value="{{ old('city', $business->city) }}">
                </div>

                <div class="col-md-3">
                  <label class="form-label">State</label>
                  <input type="text" name="state" class="form-control"
                    value="{{ old('state', $business->state) }}">
                </div>

                <div class="col-md-3">
                  <label class="form-label">Postal Code</label>
                  <input type="text" name="postal_code" class="form-control"
                    value="{{ old('postal_code', $business->postal_code) }}">
                </div>

                <div class="col-md-3">
                  <label class="form-label">Logo</label>
                  <input type="file" name="logo" class="form-control @error('logo') is-invalid @enderror">
                  @error('logo')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror

                  @if ($business->logo)
                    <div class="mt-2">
                      <img src="{{ asset('storage/' . $business->logo) }}" alt="Business Logo"
                        style="max-height: 80px; max-width: 180px;">
                    </div>
                  @endif
                </div>

                <div class="col-12 mt-2">
                  <hr>
                  <h5 class="mb-3">Currency & Regional Settings</h5>
                </div>

                <div class="col-md-3">
                  <label class="form-label">Base Currency</label>
                  <select name="base_currency" class="form-select">
                    <option value="">Select</option>
                    <option value="INR" @selected(old('base_currency', $business->base_currency) === 'INR')>INR</option>
                    <option value="USD" @selected(old('base_currency', $business->base_currency) === 'USD')>USD</option>
                    <option value="EUR" @selected(old('base_currency', $business->base_currency) === 'EUR')>EUR</option>
                    <option value="AED" @selected(old('base_currency', $business->base_currency) === 'AED')>AED</option>
                    <option value="SAR" @selected(old('base_currency', $business->base_currency) === 'SAR')>SAR</option>
                  </select>
                </div>

                <div class="col-md-3">
                  <label class="form-label">Fiscal Year</label>
                  <input type="text" name="fiscal_year" class="form-control"
                    value="{{ old('fiscal_year', $business->fiscal_year) }}">
                </div>

                <div class="col-md-2">
                  <label class="form-label">Timezone</label>
                  <input type="text" name="timezone" class="form-control"
                    value="{{ old('timezone', $business->timezone) }}">
                </div>

                <div class="col-md-2">
                  <label class="form-label">Language</label>
                  <input type="text" name="language" class="form-control"
                    value="{{ old('language', $business->language) }}">
                </div>

                <div class="col-md-1">
                  <label class="form-label">Date Format</label>
                  <input type="text" name="date_format" class="form-control"
                    value="{{ old('date_format', $business->date_format) }}">
                </div>

                <div class="col-md-1">
                  <label class="form-label">Separator</label>
                  <input type="text" name="date_separator" class="form-control"
                    value="{{ old('date_separator', $business->date_separator) }}">
                </div>

                <div class="col-12 mt-2">
                  <hr>
                  <h5 class="mb-3">Bank Details</h5>
                </div>

                <div class="col-md-4">
                  <label class="form-label">Account Name</label>
                  <input type="text" name="bank_account_name" class="form-control"
                    value="{{ old('bank_account_name', $business->bank_account_name) }}">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Bank Name</label>
                  <input type="text" name="bank_name" class="form-control"
                    value="{{ old('bank_name', $business->bank_name) }}">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Branch</label>
                  <input type="text" name="bank_branch" class="form-control"
                    value="{{ old('bank_branch', $business->bank_branch) }}">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Account Number</label>
                  <input type="text" name="bank_account_number" class="form-control"
                    value="{{ old('bank_account_number', $business->bank_account_number) }}">
                </div>

                <div class="col-md-4">
                  <label class="form-label">IFSC</label>
                  <input type="text" name="bank_ifsc" class="form-control"
                    value="{{ old('bank_ifsc', $business->bank_ifsc) }}">
                </div>

                <div class="col-md-4">
                  <label class="form-label">SWIFT Code</label>
                  <input type="text" name="bank_swift_code" class="form-control"
                    value="{{ old('bank_swift_code', $business->bank_swift_code) }}">
                </div>

                <div class="col-12 mt-2">
                  <hr>
                  <h5 class="mb-3">Invoice Settings</h5>
                </div>

                <div class="col-md-3">
                  <label class="form-label">Invoice Prefix</label>
                  <input type="text" name="invoice_prefix" class="form-control"
                    value="{{ old('invoice_prefix', $business->invoice_prefix) }}">
                </div>

                <div class="col-md-3">
                  <label class="form-label">Starting Number</label>
                  <input type="number" name="invoice_start_number" min="1" class="form-control"
                    value="{{ old('invoice_start_number', $business->invoice_start_number ?? 1) }}">
                </div>

                <div class="col-md-3">
                  <label class="form-label">Due Days</label>
                  <input type="number" name="invoice_due_days" min="0" class="form-control"
                    value="{{ old('invoice_due_days', $business->invoice_due_days ?? 0) }}">
                </div>

                <div class="col-md-3">
                  <label class="form-label">Invoice Print Type</label>
                  <select name="invoice_print_type" class="form-select">
                    <option value="a4" @selected(old('invoice_print_type', $business->invoice_print_type ?? 'a4') === 'a4')>A4</option>
                    <option value="thermal_58" @selected(old('invoice_print_type', $business->invoice_print_type) === 'thermal_58')>Thermal 58mm</option>
                    <option value="thermal_80" @selected(old('invoice_print_type', $business->invoice_print_type) === 'thermal_80')>Thermal 80mm</option>
                  </select>
                </div>

                <div class="col-md-6 d-flex align-items-end">
                  <div class="form-check me-4">
                    <input class="form-check-input" type="checkbox" name="show_logo_on_invoice" value="1"
                      {{ old('show_logo_on_invoice', $business->show_logo_on_invoice) ? 'checked' : '' }}>
                    <label class="form-check-label">Show Logo</label>
                  </div>

                  <div class="form-check me-4">
                    <input class="form-check-input" type="checkbox" name="show_bank_details_on_invoice" value="1"
                      {{ old('show_bank_details_on_invoice', $business->show_bank_details_on_invoice) ? 'checked' : '' }}>
                    <label class="form-check-label">Show Bank</label>
                  </div>

                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="show_upi_on_invoice" value="1"
                      {{ old('show_upi_on_invoice', $business->show_upi_on_invoice) ? 'checked' : '' }}>
                    <label class="form-check-label">Show UPI</label>
                  </div>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Invoice Footer</label>
                  <textarea name="invoice_footer" rows="4" class="form-control">{{ old('invoice_footer', $business->invoice_footer) }}</textarea>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Invoice Terms</label>
                  <textarea name="invoice_terms" rows="4" class="form-control">{{ old('invoice_terms', $business->invoice_terms) }}</textarea>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Master Warranty Letter PDF</label>
                  <input type="file" name="warranty_letter" accept="application/pdf"
                    class="form-control @error('warranty_letter') is-invalid @enderror">
                  @error('warranty_letter')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                  <small class="text-muted d-block mt-1">Upload once; selected invoices append this PDF automatically.</small>
                  @if ($business->warranty_letter_path)
                    <a class="btn btn-sm btn-label-primary mt-2" target="_blank"
                      href="{{ asset('storage/' . $business->warranty_letter_path) }}">View current Warranty Letter</a>
                  @endif
                </div>

                <div class="col-12 mt-2">
                  <hr>
                  <h5 class="mb-3">WhatsApp Invoice Sharing</h5>
                </div>

                <div class="col-md-3 d-flex align-items-end">
                  <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="whatsapp_enabled" value="1"
                      {{ old('whatsapp_enabled', $business->whatsapp_enabled) ? 'checked' : '' }}>
                    <label class="form-check-label">Enable WhatsApp Sharing</label>
                  </div>
                </div>

                <div class="col-md-9">
                  <label class="form-label">Fast2SMS API Key</label>
                  <textarea name="whatsapp_api_key" rows="2" class="form-control"
                    placeholder="Paste Fast2SMS API key">{{ old('whatsapp_api_key', $business->whatsapp_api_key) }}</textarea>
                </div>

                <div class="col-md-4">
                  <label class="form-label">Phone Number ID</label>
                  <input type="text" name="whatsapp_phone_number_id" class="form-control"
                    value="{{ old('whatsapp_phone_number_id', $business->whatsapp_phone_number_id) }}"
                    placeholder="Fast2SMS WABA phone number id">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Template Message ID</label>
                  <input type="text" name="whatsapp_message_id" class="form-control"
                    value="{{ old('whatsapp_message_id', $business->whatsapp_message_id ?: '16213') }}"
                    placeholder="Example: 16213">
                </div>

                <div class="col-md-4">
                  <label class="form-label">Template Language</label>
                  <input type="text" name="whatsapp_template_language" class="form-control"
                    value="{{ old('whatsapp_template_language', $business->whatsapp_template_language ?: 'en') }}"
                    placeholder="en">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Template Name</label>
                  <input type="text" name="whatsapp_template_name" class="form-control"
                    value="{{ old('whatsapp_template_name', $business->whatsapp_template_name ?: 'invoice_ready') }}"
                    placeholder="invoice_ready">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Template Preview / Notes</label>
                  <textarea name="whatsapp_invoice_template" rows="4" class="form-control"
                    placeholder="Hello @{{1}},&#10;&#10;Your invoice from @{{2}} is ready.&#10;&#10;Invoice No: @{{3}}&#10;Amount: {{ $currencySymbol }}@{{4}}&#10;&#10;Download here:&#10;@{{5}}&#10;&#10;Thank you for your business.">{{ old('whatsapp_invoice_template', $business->whatsapp_invoice_template) }}</textarea>
                </div>

                <div class="col-12 mt-2">
                  <hr>
                  <h5 class="mb-1">E-Way Bill Integration</h5>
                  <p class="text-muted mb-3">Credentials are encrypted at rest and are never shown again after saving.</p>
                  @if (empty($ewayConfigurationIssues))
                    <div class="alert alert-success mb-3">Saved E-Way Bill settings are complete. Use the connection test below before generating a live bill.</div>
                  @else
                    <div class="alert alert-warning mb-3">
                      <div class="fw-semibold mb-1">Configuration needs attention:</div>
                      <ul class="mb-0 ps-3">
                        @foreach ($ewayConfigurationIssues as $issue)
                          <li>{{ $issue }}</li>
                        @endforeach
                      </ul>
                    </div>
                  @endif
                </div>

                <div class="col-md-3 d-flex align-items-end">
                  <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="eway_enabled" value="1"
                      @checked(old('eway_enabled', $business->eway_enabled))>
                    <label class="form-check-label">Enable API Integration</label>
                  </div>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Gateway Base URL</label>
                  <input type="url" name="eway_base_url" class="form-control"
                    value="{{ old('eway_base_url', $business->eway_base_url) }}" placeholder="https://authorised-gsp.example">
                </div>
                <div class="col-md-3">
                  <label class="form-label">Generate Path</label>
                  <input type="text" name="eway_generate_path" class="form-control"
                    value="{{ old('eway_generate_path', $business->eway_generate_path ?: '/eway-bills') }}">
                </div>

                @foreach ([
                  'eway_api_key' => 'API Key',
                  'eway_client_id' => 'Client ID',
                  'eway_client_secret' => 'Client Secret',
                  'eway_auth_token' => 'Auth Token',
                ] as $field => $label)
                  <div class="col-md-6">
                    <label class="form-label">{{ $label }}</label>
                    <input type="password" name="{{ $field }}" class="form-control" autocomplete="new-password"
                      placeholder="{{ filled($business->{$field}) ? 'Configured — leave blank to keep current value' : 'Enter credential' }}">
                  </div>
                @endforeach

                <div class="col-md-3">
                  <label class="form-label">GSTIN</label>
                  <input type="text" name="eway_gstin" maxlength="15" class="form-control text-uppercase"
                    value="{{ old('eway_gstin', $business->eway_gstin ?: $business->gstin) }}">
                </div>
                <div class="col-md-3">
                  <label class="form-label">State Code</label>
                  <input type="text" name="eway_state_code" maxlength="2" class="form-control"
                    value="{{ old('eway_state_code', $business->eway_state_code) }}">
                </div>
                <div class="col-md-3">
                  <label class="form-label">PIN Code</label>
                  <input type="text" name="eway_pincode" maxlength="6" class="form-control"
                    value="{{ old('eway_pincode', $business->eway_pincode ?: $business->postal_code) }}">
                </div>
                <div class="col-md-3">
                  <label class="form-label">Timeout (seconds)</label>
                  <input type="number" name="eway_timeout" min="5" max="120" class="form-control"
                    value="{{ old('eway_timeout', $business->eway_timeout ?: 30) }}">
                </div>
                <div class="col-12">
                  <button type="submit" class="btn btn-label-info"
                    formaction="{{ route('admin.business.profile.eway-test') }}" formmethod="POST" formnovalidate>
                    Test Saved API Connection
                  </button>
                  <div class="form-text">Runs a non-generating OPTIONS request against the saved generate endpoint.</div>
                </div>
              </div>
            </div>

            <div class="card-footer d-flex justify-content-end">
              <button type="submit" class="btn btn-primary">
                Save Business Profile
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
