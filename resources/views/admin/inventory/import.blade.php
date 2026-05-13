@extends('layouts/layoutMaster')

@php
  $rolePrefix = 'admin';

  if (auth()->user()->hasRole('Directors')) {
      $rolePrefix = 'directors';
  } elseif (auth()->user()->hasRole('Accounts')) {
      $rolePrefix = 'accounts';
  } elseif (auth()->user()->hasRole('Store Manager')) {
      $rolePrefix = 'store-manager';
  } elseif (auth()->user()->hasRole('Billing')) {
      $rolePrefix = 'billing';
  } elseif (auth()->user()->hasRole('Sales')) {
      $rolePrefix = 'sales';
  }

  $branchParam = request()->route('branch')
      ? ['branch' => request()->route('branch')]
      : [];

  $isAdminInventory = $rolePrefix === 'admin';

  $activeBranchId =
      request()->route('branch')?->id ??
      (request()->route('branch') ??
          (session('active_branch_id') ?? auth()->user()->default_branch_id));

  $activeBranch = $branches->firstWhere('id', (int) $activeBranchId);
@endphp

@section('title', 'Import Inventory')

@section('content')
<div class="row g-4">
  <div class="col-12">
    @include('components.app-alerts')
  </div>

  <div class="col-12">
    <div class="card border shadow-none">
      <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h4 class="mb-1">Import Inventory</h4>
          <p class="text-muted mb-0">Upload CSV or Excel with branch-wise stock and product master data.</p>
        </div>

        <a href="{{ route($rolePrefix . '.inventory.import.template', $branchParam) }}" class="btn btn-success">
          <i class="icon-base ti tabler-download me-1"></i> Download Template
        </a>
      </div>

      <div class="card-body">
          <div class="alert alert-info mb-4">
          <div class="fw-semibold mb-1">Import notes</div>
          <div>Use the `CATEGORY` column for category-wise stock import.</div>
          <div>Use `MRP / SELLING PRICE` for regular customer billing and `DEALER PRICE` for dealer billing.</div>
          <div>If the category does not exist, it will be created automatically for this business.</div>
          <div>Product photos can be added one by one from the inventory create/edit page after bulk import.</div>
        </div>

        <form method="POST"
              action="{{ route($rolePrefix . '.inventory.import.store', $branchParam) }}"
              enctype="multipart/form-data">
          @csrf

          <div class="row g-3">
            @if($isAdminInventory)
              <div class="col-md-6">
                <label class="form-label">Branch</label>
                <select name="branch_id" class="form-select">
                  <option value="">Select Branch</option>
                  @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string)old('branch_id') === (string)$branch->id)>
                      {{ $branch->name }} ({{ $branch->code }})
                    </option>
                  @endforeach
                </select>
              </div>
            @else
              <div class="col-md-6">
                <label class="form-label">Branch</label>
                <input type="text" class="form-control"
                       value="{{ $activeBranch->name ?? 'Current Branch' }}" readonly>
                <input type="hidden" name="branch_id" value="{{ $activeBranchId }}">
              </div>
            @endif

            <div class="col-md-6">
              <label class="form-label">Import File</label>
              <input type="file" name="file" class="form-control" accept=".csv,.xls,.xlsx" required>
            </div>

            <div class="col-12">
              <button type="submit" class="btn btn-primary">
                <i class="icon-base ti tabler-upload me-1"></i> Upload Inventory
              </button>
              <a href="{{ route($rolePrefix . '.inventory.items.index', $branchParam) }}" class="btn btn-label-secondary ms-2">
                Back
              </a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
