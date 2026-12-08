@php
  $selectedBranchId = (string) old('branch_id', $dealer->branch_id ?? ($routeParams['branch'] ?? ''));
@endphp

<div class="row g-4">
  @if (($partyType ?? $dealer->party_type) === 'vendor')
    <div class="col-md-4">
      <label class="form-label">Branch</label>
      <select name="branch_id" class="form-select">
        <option value="">All / Shared</option>
        @foreach ($branches as $branch)
          <option value="{{ $branch->id }}" @selected($selectedBranchId === (string) $branch->id)>{{ $branch->name }}</option>
        @endforeach
      </select>
    </div>
  @else
    <input type="hidden" name="branch_id" value="">
    <div class="col-md-4">
      <label class="form-label">Availability</label>
      <input type="text" class="form-control" value="All Branches" readonly>
      <div class="form-text">This {{ strtolower($partyLabel ?? 'dealer') }} can be selected on invoices from every branch.</div>
    </div>
  @endif

  <div class="col-md-4">
    <label class="form-label">Type</label>
    <input type="hidden" name="party_type" value="{{ $partyType ?? ($dealer->party_type ?? 'dealer') }}">
    <input type="text" class="form-control" value="{{ $partyLabel ?? ucfirst($dealer->party_type ?? 'dealer') }}" readonly>
  </div>

  <div class="col-md-4">
    <label class="form-label">{{ $partyLabel ?? 'Dealer' }} Business Name <span class="text-danger">*</span></label>
    <input type="text" name="business_name" class="form-control @error('business_name') is-invalid @enderror"
      value="{{ old('business_name', $dealer->business_name) }}" required>
    @error('business_name')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-4">
    <label class="form-label">Type of Business</label>
    <input type="text" name="type_of_business" class="form-control"
      value="{{ old('type_of_business', $dealer->type_of_business) }}" placeholder="Proprietorship / Partnership / Pvt Ltd / LLP">
  </div>

  <div class="col-md-4">
    <label class="form-label">Year Established</label>
    <input type="text" name="year_established" class="form-control"
      value="{{ old('year_established', $dealer->year_established) }}">
  </div>

  <div class="col-md-4">
    <label class="form-label">Contact Person</label>
    <input type="text" name="contact_person" class="form-control"
      value="{{ old('contact_person', $dealer->contact_person) }}">
  </div>

  <div class="col-md-4">
    <label class="form-label">Designation</label>
    <input type="text" name="designation" class="form-control"
      value="{{ old('designation', $dealer->designation) }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">Phone</label>
    <input type="text" name="phone" class="form-control" value="{{ old('phone', $dealer->phone) }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">Alternate Phone</label>
    <input type="text" name="alternate_phone" class="form-control"
      value="{{ old('alternate_phone', $dealer->alternate_phone) }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">Email</label>
    <input type="email" name="email" class="form-control" value="{{ old('email', $dealer->email) }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">GSTIN</label>
    <input type="text" name="gstin" class="form-control text-uppercase" maxlength="15"
      value="{{ old('gstin', $dealer->gstin) }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">PAN No</label>
    <input type="text" name="pan_no" class="form-control text-uppercase"
      value="{{ old('pan_no', $dealer->pan_no) }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">City</label>
    <input type="text" name="city" class="form-control" value="{{ old('city', $dealer->city) }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">State</label>
    <input type="text" name="state" class="form-control" value="{{ old('state', $dealer->state) }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">PIN Code</label>
    <input type="text" name="pin_code" class="form-control" value="{{ old('pin_code', $dealer->pin_code) }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">Country</label>
    <input type="text" name="country" class="form-control" value="{{ old('country', $dealer->country ?: 'India') }}">
  </div>

  <div class="col-md-4">
    <label class="form-label">Opening Balance</label>
    <input type="number" step="0.01" min="0" name="opening_balance" class="form-control"
      value="{{ old('opening_balance', $dealer->opening_balance ?? 0) }}">
  </div>

  <div class="col-md-4">
    <label class="form-label">Credit Limit</label>
    <input type="number" step="0.01" min="0" name="credit_limit" class="form-control"
      value="{{ old('credit_limit', $dealer->credit_limit ?? 0) }}">
  </div>

  <div class="col-md-4">
    <label class="form-label">Payment Terms (Days)</label>
    <input type="number" min="0" name="payment_terms_days" class="form-control"
      value="{{ old('payment_terms_days', $dealer->payment_terms_days ?? 0) }}">
  </div>

  <div class="col-md-6">
    <label class="form-label">Billing Address</label>
    <textarea name="billing_address" class="form-control" rows="4">{{ old('billing_address', $dealer->billing_address) }}</textarea>
  </div>

  <div class="col-md-6">
    <label class="form-label">Shipping Address</label>
    <textarea name="shipping_address" class="form-control" rows="4">{{ old('shipping_address', $dealer->shipping_address) }}</textarea>
  </div>

  <div class="col-md-6">
    <label class="form-label">Current Business Activity</label>
    <textarea name="current_business_activity" class="form-control" rows="3">{{ old('current_business_activity', $dealer->current_business_activity) }}</textarea>
  </div>

  <div class="col-md-6">
    <label class="form-label">Existing Brands / Companies</label>
    <textarea name="existing_brands" class="form-control" rows="3">{{ old('existing_brands', $dealer->existing_brands) }}</textarea>
  </div>

  <div class="col-md-4">
    <label class="form-label">Monthly Turnover</label>
    <select name="monthly_turnover" class="form-select">
      @foreach (['' => 'Select', 'below_5l' => 'Below 5L', '5_20l' => '5-20L', '20_50l' => '20L-50L', '50l_plus' => '50L+'] as $value => $label)
        <option value="{{ $value }}" @selected(old('monthly_turnover', $dealer->monthly_turnover) === $value)>{{ $label }}</option>
      @endforeach
    </select>
  </div>

  <div class="col-md-4">
    <label class="form-label">Experience Years</label>
    <input type="text" name="experience_years" class="form-control"
      value="{{ old('experience_years', $dealer->experience_years) }}">
  </div>

  <div class="col-md-4">
    <label class="form-label">Credit Requirement</label>
    <input type="text" name="credit_requirement" class="form-control"
      value="{{ old('credit_requirement', $dealer->credit_requirement) }}">
  </div>

  <div class="col-md-4">
    <label class="form-label">Bank Name</label>
    <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $dealer->bank_name) }}">
  </div>

  <div class="col-md-4">
    <label class="form-label">Account Number</label>
    <input type="text" name="bank_account_number" class="form-control"
      value="{{ old('bank_account_number', $dealer->bank_account_number) }}">
  </div>

  <div class="col-md-4">
    <label class="form-label">IFSC Code</label>
    <input type="text" name="bank_ifsc" class="form-control text-uppercase"
      value="{{ old('bank_ifsc', $dealer->bank_ifsc) }}">
  </div>

  <div class="col-md-8">
    <label class="form-label d-block">Documents Received</label>
    @php
      $checkedDocs = old('document_checklist', $dealer->document_checklist ?? []);
      $requiredDocs = [
          'gst_certificate' => 'GST Certificate',
          'pan_card' => 'PAN Card Copy',
          'business_registration' => 'Business Registration Certificate',
          'address_proof' => 'Address Proof',
          'bank_statement' => 'Bank Statement / Cancelled Cheque',
      ];
    @endphp
    <div class="row g-2">
      @foreach ($requiredDocs as $value => $label)
        <div class="col-md-6">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="document_checklist[]" value="{{ $value }}"
              id="doc_{{ $value }}" @checked(in_array($value, $checkedDocs, true))>
            <label class="form-check-label" for="doc_{{ $value }}">{{ $label }}</label>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="col-md-4">
    <label class="form-label d-block">TDS Default</label>
    <div class="form-check form-switch mb-2">
      <input class="form-check-input" type="checkbox" name="tds_enabled" value="1" id="tds_enabled"
        @checked(old('tds_enabled', $dealer->tds_enabled ?? false))>
      <label class="form-check-label" for="tds_enabled">Apply TDS on vouchers</label>
    </div>
    <input type="number" step="0.01" min="0" max="100" name="default_tds_percent" class="form-control"
      value="{{ old('default_tds_percent', $dealer->default_tds_percent ?? 0) }}" placeholder="TDS %">
  </div>

  <div class="col-md-8">
    <label class="form-label">{{ $partyLabel ?? 'Dealer' }} Application Upload</label>
    <input type="file" name="application_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
    @if ($dealer->application_path)
      <div class="mt-2 d-flex gap-3 align-items-center flex-wrap">
        <a href="{{ asset('storage/' . $dealer->application_path) }}" target="_blank"
          class="btn btn-sm btn-label-primary">View Uploaded Application</a>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="remove_application" value="1" id="remove_application">
          <label class="form-check-label" for="remove_application">Remove current file</label>
        </div>
      </div>
    @endif
  </div>

  <div class="col-md-4 d-flex align-items-end">
    <div class="form-check form-switch">
      <input class="form-check-input" type="checkbox" name="status" value="1" id="dealer_status"
        @checked(old('status', $dealer->status ?? true))>
      <label class="form-check-label" for="dealer_status">Active {{ $partyLabel ?? 'Dealer' }}</label>
    </div>
  </div>

  <div class="col-12">
    <label class="form-label">Notes</label>
    <textarea name="notes" class="form-control" rows="4">{{ old('notes', $dealer->notes) }}</textarea>
  </div>
</div>

<div class="mt-4 d-flex justify-content-end gap-2">
  <a href="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.index', $routeParams) }}" class="btn btn-label-secondary">Cancel</a>
  <button type="submit" class="btn btn-primary">Save {{ $partyLabel ?? 'Dealer' }}</button>
</div>
