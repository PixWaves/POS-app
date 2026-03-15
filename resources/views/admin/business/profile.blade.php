@extends('layouts/layoutMaster')

@section('title', 'Business Profile')

@section('content')
  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')

      <div class="card mb-6">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h4 class="mb-1">Business Profile</h4>
            <p class="mb-0 text-body-secondary">Manage your business details, logo, currency, and invoice settings.</p>
          </div>
          <span class="badge bg-label-primary">ID: {{ $business->id }}</span>
        </div>

        <div class="card-body pt-5">
          <form method="POST" action="{{ route('admin.business.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="alert alert-primary d-flex align-items-start mb-5" role="alert">
              <span class="alert-icon rounded">
                <i class="icon-base ti tabler-info-circle icon-md"></i>
              </span>
              <div class="ms-2">
                Update your organization profile here. This logo and business information will be used in invoice, PDF,
                and email templates.
              </div>
            </div>

            <div class="row g-6">
              <div class="col-lg-6">
                <label class="form-label">Business Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $business->name) }}"
                  required>
              </div>

              <div class="col-lg-6">
                <label class="form-label">Contact Person</label>
                <input type="text" name="contact_person" class="form-control"
                  value="{{ old('contact_person', $business->contact_person) }}">
              </div>

              <div class="col-lg-4">
                <label class="form-label">Business Type</label>
                <select name="business_type" class="form-select">
                  <option value="">Select Type</option>
                  <option value="Electronics & appliances"
                    {{ old('business_type', $business->business_type) == 'Electronics & appliances' ? 'selected' : '' }}>
                    Electronics & appliances</option>
                  <option value="Restaurant"
                    {{ old('business_type', $business->business_type) == 'Restaurant' ? 'selected' : '' }}>Restaurant
                  </option>
                  <option value="Retail"
                    {{ old('business_type', $business->business_type) == 'Retail' ? 'selected' : '' }}>Retail</option>
                  <option value="Wholesale"
                    {{ old('business_type', $business->business_type) == 'Wholesale' ? 'selected' : '' }}>Wholesale
                  </option>
                  <option value="Service"
                    {{ old('business_type', $business->business_type) == 'Service' ? 'selected' : '' }}>Service</option>
                </select>
              </div>

              <div class="col-lg-4">
                <label class="form-label">Business Location</label>
                <select name="country" class="form-select">
                  <option value="">Select Country</option>
                  <option value="India" {{ old('country', $business->country) == 'India' ? 'selected' : '' }}>India
                  </option>
                  <option value="Bahrain" {{ old('country', $business->country) == 'Bahrain' ? 'selected' : '' }}>Bahrain
                  </option>
                  <option value="UAE" {{ old('country', $business->country) == 'UAE' ? 'selected' : '' }}>UAE</option>
                  <option value="Saudi Arabia"
                    {{ old('country', $business->country) == 'Saudi Arabia' ? 'selected' : '' }}>Saudi Arabia</option>
                  <option value="USA" {{ old('country', $business->country) == 'USA' ? 'selected' : '' }}>USA</option>
                </select>
              </div>

              <div class="col-lg-4">
                <label class="form-label">Phone <span class="text-danger">*</span></label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $business->phone) }}">
              </div>

              <div class="col-lg-6">
                <label class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $business->email) }}"
                  required>
              </div>

              <div class="col-lg-6">
                <label class="form-label">Website</label>
                <input type="text" name="website" class="form-control"
                  value="{{ old('website', $business->website) }}">
              </div>

              <div class="col-lg-6">
                <label class="form-label">GSTIN</label>
                <input type="text" name="gstin" class="form-control" value="{{ old('gstin', $business->gstin) }}">
              </div>

              <div class="col-lg-6">
                <label class="form-label">Invoice Prefix</label>
                <input type="text" name="invoice_prefix" class="form-control"
                  value="{{ old('invoice_prefix', $business->invoice_prefix) }}" placeholder="INV">
              </div>

              <div class="col-lg-6">
                <label class="form-label">Logo</label>
                <input type="file" name="logo" class="form-control">
                <small class="text-body-secondary">Preferred image: PNG/JPG/WEBP, max 1MB.</small>

                @if ($business->logo)
                  <div class="mt-3 p-3 border rounded text-center">
                    <img src="{{ asset('storage/' . $business->logo) }}" alt="Business Logo" style="max-height: 80px;">
                  </div>
                @endif
              </div>

              <div class="col-lg-6">
                <label class="form-label">Current Currency Symbol</label>
                <input type="text" class="form-control" id="currency_symbol_preview"
                  value="{{ old('base_currency', $business->base_currency) == 'INR' ? '₹' : (old('base_currency', $business->base_currency) == 'USD' ? '$' : (old('base_currency', $business->base_currency) == 'EUR' ? '€' : (old('base_currency', $business->base_currency) == 'AED' ? 'د.إ' : (old('base_currency', $business->base_currency) == 'SAR' ? '﷼' : $business->currency_symbol)))) }}"
                  readonly>
              </div>
            </div>

            <hr class="my-6">

            <div class="row g-6">
              <div class="col-lg-6">
                <label class="form-label">Address Line 1</label>
                <input type="text" name="address_line_1" class="form-control"
                  value="{{ old('address_line_1', $business->address_line_1) }}">
              </div>

              <div class="col-lg-6">
                <label class="form-label">Address Line 2</label>
                <input type="text" name="address_line_2" class="form-control"
                  value="{{ old('address_line_2', $business->address_line_2) }}">
              </div>

              <div class="col-lg-4">
                <label class="form-label">City</label>
                <input type="text" name="city" class="form-control" value="{{ old('city', $business->city) }}">
              </div>

              <div class="col-lg-4">
                <label class="form-label">State</label>
                <input type="text" name="state" class="form-control"
                  value="{{ old('state', $business->state) }}">
              </div>

              <div class="col-lg-4">
                <label class="form-label">ZIP / Postal Code</label>
                <input type="text" name="postal_code" class="form-control"
                  value="{{ old('postal_code', $business->postal_code) }}">
              </div>
            </div>

            <hr class="my-6">

            <div class="row g-6">
              <div class="col-lg-4">
                <label class="form-label">Fiscal Year</label>
                <select name="fiscal_year" class="form-select">
                  <option value="">Select Fiscal Year</option>
                  <option value="April - March"
                    {{ old('fiscal_year', $business->fiscal_year) == 'April - March' ? 'selected' : '' }}>April - March
                  </option>
                  <option value="January - December"
                    {{ old('fiscal_year', $business->fiscal_year) == 'January - December' ? 'selected' : '' }}>January -
                    December</option>
                </select>
              </div>

              <div class="col-lg-4">
                <label class="form-label">Base Currency</label>
                <select name="base_currency" id="base_currency" class="form-select">
                  <option value="">Select Currency</option>
                  <option value="INR"
                    {{ old('base_currency', $business->base_currency) == 'INR' ? 'selected' : '' }}>INR</option>
                  <option value="USD"
                    {{ old('base_currency', $business->base_currency) == 'USD' ? 'selected' : '' }}>USD</option>
                  <option value="EUR"
                    {{ old('base_currency', $business->base_currency) == 'EUR' ? 'selected' : '' }}>EUR</option>
                  <option value="AED"
                    {{ old('base_currency', $business->base_currency) == 'AED' ? 'selected' : '' }}>AED</option>
                  <option value="SAR"
                    {{ old('base_currency', $business->base_currency) == 'SAR' ? 'selected' : '' }}>SAR</option>
                </select>
              </div>

              <div class="col-lg-4">
                <label class="form-label">Time Zone</label>
                <input type="text" name="timezone" class="form-control"
                  value="{{ old('timezone', $business->timezone) }}" placeholder="(GMT +05:30) India Standard Time">
              </div>

              <div class="col-lg-4">
                <label class="form-label">Language</label>
                <select name="language" class="form-select">
                  <option value="">Select Language</option>
                  <option value="English" {{ old('language', $business->language) == 'English' ? 'selected' : '' }}>
                    English</option>
                  <option value="Arabic" {{ old('language', $business->language) == 'Arabic' ? 'selected' : '' }}>Arabic
                  </option>
                  <option value="Tamil" {{ old('language', $business->language) == 'Tamil' ? 'selected' : '' }}>Tamil
                  </option>
                </select>
              </div>

              <div class="col-lg-4">
                <label class="form-label">Date Format</label>
                <select name="date_format" class="form-select">
                  <option value="">Select Format</option>
                  <option value="dd/MM/yyyy"
                    {{ old('date_format', $business->date_format) == 'dd/MM/yyyy' ? 'selected' : '' }}>dd/MM/yyyy
                  </option>
                  <option value="MM/dd/yyyy"
                    {{ old('date_format', $business->date_format) == 'MM/dd/yyyy' ? 'selected' : '' }}>MM/dd/yyyy
                  </option>
                  <option value="yyyy-MM-dd"
                    {{ old('date_format', $business->date_format) == 'yyyy-MM-dd' ? 'selected' : '' }}>yyyy-MM-dd
                  </option>
                </select>
              </div>

              <div class="col-lg-4">
                <label class="form-label">Date Separator</label>
                <select name="date_separator" class="form-select">
                  <option value="">Select Separator</option>
                  <option value="/"
                    {{ old('date_separator', $business->date_separator) == '/' ? 'selected' : '' }}>/</option>
                  <option value="-"
                    {{ old('date_separator', $business->date_separator) == '-' ? 'selected' : '' }}>-</option>
                  <option value="."
                    {{ old('date_separator', $business->date_separator) == '.' ? 'selected' : '' }}>.</option>
                </select>
              </div>
            </div>

            <div class="mt-6 text-end">
              <button type="submit" class="btn btn-primary">
                <i class="icon-base ti tabler-device-floppy me-1"></i>
                Save Business Profile
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const currencySelect = document.getElementById('base_currency');
      const symbolPreview = document.getElementById('currency_symbol_preview');

      const currencyMap = {
        INR: '₹',
        USD: '$',
        EUR: '€',
        AED: 'د.إ',
        SAR: '﷼'
      };

      if (currencySelect) {
        currencySelect.addEventListener('change', function() {
          symbolPreview.value = currencyMap[this.value] || '';
        });
      }
    });
  </script>
@endsection
