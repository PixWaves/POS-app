@extends('layouts.layoutMaster')

@section('title', 'Edit Branch')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
      <div class="card-header">
        <h4 class="card-title mb-1">Edit Branch</h4>
        <p class="text-muted mb-0">Update branch details.</p>
      </div>

      <div class="card-body">
        @if ($errors->any())
          <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="POST" action="{{ route('admin.branches.update', $branch->id) }}" enctype="multipart/form-data">
          @csrf
          @method('PUT')

          <div class="row g-4">
            <div class="col-md-6">
              <label class="form-label">Branch Name <span class="text-danger">*</span></label>
              <input type="text" name="name" value="{{ old('name', $branch->name) }}"
                class="form-control text-uppercase" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Branch Code</label>
              <input type="text" name="code" value="{{ old('code', $branch->code) }}"
                class="form-control text-uppercase">
            </div>

            <div class="col-md-4">
              <label class="form-label">Invoice Prefix</label>
              <input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $branch->invoice_prefix) }}"
                class="form-control text-uppercase">
            </div>

            <div class="col-md-4">
              <label class="form-label">Invoice Start Number</label>
              <input type="number" min="1" name="invoice_start_number"
                value="{{ old('invoice_start_number', $branch->invoice_start_number ?: 1) }}" class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label">Proforma Prefix</label>
              <input type="text" name="proforma_prefix" value="{{ old('proforma_prefix', $branch->proforma_prefix) }}"
                class="form-control text-uppercase" placeholder="NGP-CH">
            </div>

            <div class="col-md-4">
              <label class="form-label">Proforma Start Number</label>
              <input type="number" min="1" name="proforma_start_number"
                value="{{ old('proforma_start_number', $branch->proforma_start_number ?: 1) }}" class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label">Branch Logo</label>
              <input type="file" name="logo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
              @if ($branch->logo_path)
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo">
                  <label class="form-check-label" for="remove_logo">Remove current logo</label>
                </div>
              @endif
            </div>

            <div class="col-md-4">
              <label class="form-label">Branch Type <span class="text-danger">*</span></label>
              <select name="branch_type" class="form-select" required>
                <option value="showroom" {{ old('branch_type', $branch->branch_type) === 'showroom' ? 'selected' : '' }}>
                  Showroom</option>
                <option value="warehouse"
                  {{ old('branch_type', $branch->branch_type) === 'warehouse' ? 'selected' : '' }}>Warehouse</option>
                <option value="spares" {{ old('branch_type', $branch->branch_type) === 'spares' ? 'selected' : '' }}>
                  Spares</option>
                <option value="mixed" {{ old('branch_type', $branch->branch_type) === 'mixed' ? 'selected' : '' }}>Mixed
                </option>
              </select>
            </div>

            <div class="col-md-4">
              <label class="form-label">Contact Person</label>
              <input type="text" name="contact_person" value="{{ old('contact_person', $branch->contact_person) }}"
                class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label">Phone</label>
              <input type="text" name="phone" value="{{ old('phone', $branch->phone) }}" class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label">Email</label>
              <input type="email" name="email" value="{{ old('email', $branch->email) }}" class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label">GSTIN</label>
              <input type="text" name="gstin" value="{{ old('gstin', $branch->gstin) }}"
                class="form-control text-uppercase">
            </div>

            <div class="col-md-4">
              <label class="form-label">State</label>
              <input type="text" name="state" value="{{ old('state', $branch->state) }}" class="form-control">
            </div>

            <div class="col-md-6">
              <label class="form-label">City</label>
              <input type="text" name="city" value="{{ old('city', $branch->city) }}" class="form-control">
            </div>

            <div class="col-md-6 d-flex align-items-end">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="status" name="status" value="1"
                  {{ old('status', $branch->status) ? 'checked' : '' }}>
                <label class="form-check-label" for="status">Active</label>
              </div>
            </div>

            <div class="col-12">
              <label class="form-label">Address</label>
              <textarea name="address" rows="4" class="form-control">{{ old('address', $branch->address) }}</textarea>
            </div>

            <div class="col-12">
              <label class="form-label">Invoice Footer</label>
              <textarea name="invoice_footer" rows="3" class="form-control">{{ old('invoice_footer', $branch->invoice_footer) }}</textarea>
            </div>
          </div>

          <div class="mt-4 d-flex justify-content-end gap-2">
            <a href="{{ route('admin.branches.index') }}" class="btn btn-label-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Update Branch</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
