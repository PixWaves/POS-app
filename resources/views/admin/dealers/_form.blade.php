@php
  $selectedBranchId = (string) old('branch_id', $dealer->branch_id ?? ($routeParams['branch'] ?? ''));
@endphp

<div class="row g-4">
  <div class="col-md-4">
    <label class="form-label">Branch</label>
    <select name="branch_id" class="form-select">
      <option value="">All / Shared</option>
      @foreach ($branches as $branch)
        <option value="{{ $branch->id }}" @selected($selectedBranchId === (string) $branch->id)>{{ $branch->name }}</option>
      @endforeach
    </select>
  </div>

  <div class="col-md-4">
    <label class="form-label">Dealer Business Name <span class="text-danger">*</span></label>
    <input type="text" name="business_name" class="form-control @error('business_name') is-invalid @enderror"
      value="{{ old('business_name', $dealer->business_name) }}" required>
    @error('business_name')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-4">
    <label class="form-label">Contact Person</label>
    <input type="text" name="contact_person" class="form-control"
      value="{{ old('contact_person', $dealer->contact_person) }}">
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

  <div class="col-md-8">
    <label class="form-label">Dealer Application Upload</label>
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
      <label class="form-check-label" for="dealer_status">Active Dealer</label>
    </div>
  </div>

  <div class="col-12">
    <label class="form-label">Notes</label>
    <textarea name="notes" class="form-control" rows="4">{{ old('notes', $dealer->notes) }}</textarea>
  </div>
</div>

<div class="mt-4 d-flex justify-content-end gap-2">
  <a href="{{ route($rolePrefix . '.dealers.index', $routeParams) }}" class="btn btn-label-secondary">Cancel</a>
  <button type="submit" class="btn btn-primary">Save Dealer</button>
</div>
