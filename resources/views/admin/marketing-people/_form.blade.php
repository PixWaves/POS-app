@php
  $person = $marketingPerson ?? null;
@endphp

<div class="row g-4">
  <div class="col-md-6">
    <label class="form-label">Marketing Person Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
      value="{{ old('name', $person?->name) }}" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-3">
    <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
    <input type="text" name="mobile" class="form-control @error('mobile') is-invalid @enderror"
      value="{{ old('mobile', $person?->mobile) }}" required>
    @error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-3">
    <label class="form-label">Employee / Marketing ID <span class="text-danger">*</span></label>
    <input type="text" name="employee_id" class="form-control @error('employee_id') is-invalid @enderror"
      value="{{ old('employee_id', $person?->employee_id) }}" required>
    @error('employee_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4">
    <label class="form-label">Email</label>
    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
      value="{{ old('email', $person?->email) }}">
    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4">
    <label class="form-label">Marketing Team</label>
    <input type="text" name="team" class="form-control" value="{{ old('team', $person?->team) }}">
  </div>
  <div class="col-md-4">
    <label class="form-label">Joining Date</label>
    <input type="date" name="joining_date" class="form-control"
      value="{{ old('joining_date', optional($person?->joining_date)->format('Y-m-d')) }}">
  </div>
  <div class="col-md-8">
    <label class="form-label">Address</label>
    <textarea name="address" class="form-control" rows="3">{{ old('address', $person?->address) }}</textarea>
  </div>
  <div class="col-md-4">
    <label class="form-label d-block">Status</label>
    <div class="form-check form-switch mt-2">
      <input type="hidden" name="status" value="0">
      <input class="form-check-input" type="checkbox" name="status" value="1"
        @checked(old('status', $person?->status ?? true))>
      <label class="form-check-label">Active</label>
    </div>
  </div>
  <div class="col-12">
    <label class="form-label">Notes</label>
    <textarea name="notes" class="form-control" rows="3">{{ old('notes', $person?->notes) }}</textarea>
  </div>
</div>

<div class="d-flex gap-2 mt-5">
  <button type="submit" class="btn btn-primary">Save Marketing Person</button>
  <a href="{{ route('admin.marketing-people.index') }}" class="btn btn-label-secondary">Cancel</a>
</div>
