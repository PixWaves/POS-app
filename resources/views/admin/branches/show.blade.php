@extends('layouts/contentNavbarLayout')

@section('title', 'Branch Details')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <h4 class="card-title mb-1">{{ $branch->name }}</h4>
            <p class="text-muted mb-0">Branch profile and contact details.</p>
          </div>
          <a href="{{ route('admin.branches.index') }}" class="btn btn-label-secondary">Back</a>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-md-4">
              <div class="text-muted">Code</div>
              <div class="fw-semibold">{{ $branch->code ?: '-' }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">Type</div>
              <div class="fw-semibold">{{ $branch->branch_type ?: '-' }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">Status</div>
              <span class="badge bg-label-{{ $branch->status ? 'success' : 'secondary' }}">{{ $branch->status ? 'Active' : 'Inactive' }}</span>
            </div>
            <div class="col-md-4">
              <div class="text-muted">Contact Person</div>
              <div class="fw-semibold">{{ $branch->contact_person ?: '-' }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">Phone</div>
              <div class="fw-semibold">{{ $branch->phone ?: '-' }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">Email</div>
              <div class="fw-semibold">{{ $branch->email ?: '-' }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">GSTIN</div>
              <div class="fw-semibold">{{ $branch->gstin ?: '-' }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">Invoice Prefix</div>
              <div class="fw-semibold">{{ $branch->invoice_prefix ?: '-' }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">Invoice Start Number</div>
              <div class="fw-semibold">{{ $branch->invoice_start_number ?: 1 }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">Proforma Prefix</div>
              <div class="fw-semibold">{{ $branch->proforma_prefix ?: '-' }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">Proforma Start Number</div>
              <div class="fw-semibold">{{ $branch->proforma_start_number ?: 1 }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">City</div>
              <div class="fw-semibold">{{ $branch->city ?: '-' }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted">State</div>
              <div class="fw-semibold">{{ $branch->state ?: '-' }}</div>
            </div>
            <div class="col-12">
              <div class="text-muted">Address</div>
              <div class="fw-semibold">{!! nl2br(e($branch->address ?: '-')) !!}</div>
            </div>
            <div class="col-12">
              <div class="text-muted">Invoice Footer</div>
              <div class="fw-semibold">{!! nl2br(e($branch->invoice_footer ?: '-')) !!}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
