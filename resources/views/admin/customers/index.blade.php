{{-- resources/views/admin/customers/index.blade.php --}}
@extends('layouts/layoutMaster')

@section('title', 'Customers')

@section('content')
  @php
    if (auth()->user()->hasRole('Billing')) {
        $rolePrefix = 'billing';
    } elseif (auth()->user()->hasRole('Sales')) {
        $rolePrefix = 'sales';
    } elseif (auth()->user()->hasRole('Store Manager')) {
        $rolePrefix = 'store-manager';
    } elseif (auth()->user()->hasRole('Directors')) {
        $rolePrefix = 'directors';
    } elseif (auth()->user()->hasRole('Accounts')) {
        $rolePrefix = 'accounts';
    } elseif (auth()->user()->hasRole('Auditor')) {
        $rolePrefix = 'auditor';
    } else {
        $rolePrefix = 'admin';
    }

    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $branchParam = request()->route('branch') ? ['branch' => request()->route('branch')] : [];
    $canEditCustomers = \Illuminate\Support\Facades\Route::has($rolePrefix . '.customers.edit');
    $canToggleCustomers = \Illuminate\Support\Facades\Route::has($rolePrefix . '.customers.toggle-status');
    $canExportCustomers = \Illuminate\Support\Facades\Route::has($rolePrefix . '.customers.export');
    $selectedBranchId = $selectedBranchId ?? request('branch_id');
    $clientType = $clientType ?? request('client_type', 'all');
    $filteredExportQuery = array_filter(request()->query(), fn ($value) => $value !== null && $value !== '');
  @endphp

  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <div>
        <h4 class="mb-1">Customers</h4>
        <p class="mb-0 text-muted">Customer master and purchase history</p>
      </div>
      @if ($canExportCustomers)
        <div class="dropdown">
          <button class="btn btn-label-success dropdown-toggle" data-bs-toggle="dropdown" type="button">
            <i class="icon-base ti tabler-download me-1"></i> Export Customers
          </button>
          <div class="dropdown-menu dropdown-menu-end">
            <h6 class="dropdown-header">Excel</h6>
            <a class="dropdown-item" href="{{ route($rolePrefix . '.customers.export', array_merge($branchParam, ['format' => 'xlsx', 'scope' => 'all'])) }}">All customers</a>
            <a class="dropdown-item" href="{{ route($rolePrefix . '.customers.export', array_merge($branchParam, $filteredExportQuery, ['format' => 'xlsx', 'scope' => 'filtered'])) }}">Filtered customers</a>
            <a class="dropdown-item selected-export" data-format="xlsx" href="#">Selected customers</a>
            <div class="dropdown-divider"></div>
            <h6 class="dropdown-header">CSV</h6>
            <a class="dropdown-item" href="{{ route($rolePrefix . '.customers.export', array_merge($branchParam, ['format' => 'csv', 'scope' => 'all'])) }}">All customers</a>
            <a class="dropdown-item" href="{{ route($rolePrefix . '.customers.export', array_merge($branchParam, $filteredExportQuery, ['format' => 'csv', 'scope' => 'filtered'])) }}">Filtered customers</a>
            <a class="dropdown-item selected-export" data-format="csv" href="#">Selected customers</a>
          </div>
        </div>
      @endif
    </div>

    <div class="card-body border-bottom">
      <form method="GET">
        <div class="row g-3">
          <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control"
              placeholder="Search by name / phone / email / GSTIN">
          </div>
          @if (!request()->route('branch'))
            <div class="col-md-3">
              <select name="branch_id" class="form-select">
                <option value="">All Branches</option>
                @foreach ($branches ?? collect() as $branch)
                  <option value="{{ $branch->id }}" @selected((string) $selectedBranchId === (string) $branch->id)>
                    {{ $branch->name }}
                  </option>
                @endforeach
              </select>
            </div>
          @endif
          <div class="col-md-2">
            <select name="client_type" class="form-select">
              <option value="all" @selected($clientType === 'all')>All Clients</option>
              <option value="tax_invoice" @selected($clientType === 'tax_invoice')>Tax Invoice Clients</option>
              <option value="proforma" @selected($clientType === 'proforma')>Proforma Clients</option>
              <option value="both" @selected($clientType === 'both')>Both Proforma & Tax</option>
            </select>
          </div>
          <div class="col-md-2">
            <select name="status" class="form-select">
              <option value="">All Statuses</option>
              <option value="active" @selected(request('status') === 'active')>Active</option>
              <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
          </div>
          <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary">Filter</button>
            <a href="{{ route($rolePrefix . '.customers.index', $branchParam) }}" class="btn btn-label-secondary">Reset</a>
          </div>
        </div>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-bordered align-middle mb-0">
        <thead>
          <tr>
            @if ($canExportCustomers)<th style="width: 42px"><input type="checkbox" class="form-check-input" id="select-all-customers" aria-label="Select all customers on this page"></th>@endif
            <th>Customer</th>
            <th>Phone</th>
            <th>Tax Details</th>
            <th>Total Purchase</th>
            <th>Pending</th>
            <th>Client Type</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse($customers as $customer)
            <tr>
              @if ($canExportCustomers)<td><input type="checkbox" class="form-check-input customer-select" value="{{ $customer->id }}" aria-label="Select {{ $customer->name }}"></td>@endif
              <td>
                <div class="fw-semibold">{{ $customer->name }}</div>
                <small class="text-muted">{{ $customer->email }}</small>
              </td>
              <td>{{ $customer->phone }}</td>
              <td>
                <div>GSTIN: {{ $customer->gstin ?: '-' }}</div>
                <div>PAN: {{ $customer->pan ?: '-' }}</div>
              </td>
              <td>{{ $currencySymbol }} {{ number_format((float) ($customer->total_purchase ?? 0), 2) }}</td>
              <td class="text-danger">{{ $currencySymbol }} {{ number_format((float) ($customer->total_pending ?? 0), 2) }}</td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  <span class="badge bg-label-primary">Tax: {{ $customer->invoices_count }}</span>
                  <span class="badge bg-label-info">Proforma: {{ $customer->proforma_invoices_count }}</span>
                </div>
              </td>
              <td>
                @if ($customer->status)
                  <span class="badge bg-label-success">Active</span>
                @else
                  <span class="badge bg-label-secondary">Inactive</span>
                @endif
              </td>
              <td>
                <div class="d-inline-flex gap-1">
                  <a href="{{ route($rolePrefix . '.customers.show', array_merge($branchParam, ['customer' => $customer->id])) }}"
                    class="btn btn-sm btn-label-info">
                    View
                  </a>

                  @if ($canEditCustomers)
                    <a href="{{ route($rolePrefix . '.customers.edit', array_merge($branchParam, ['customer' => $customer->id])) }}"
                      class="btn btn-sm btn-primary">
                      Edit
                    </a>
                  @endif

                  @if ($canToggleCustomers)
                    <form method="POST"
                      action="{{ route($rolePrefix . '.customers.toggle-status', array_merge($branchParam, ['customer' => $customer->id])) }}">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-sm btn-label-{{ $customer->status ? 'warning' : 'success' }}">
                        {{ $customer->status ? 'Inactive' : 'Active' }}
                      </button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ $canExportCustomers ? 9 : 8 }}" class="text-center py-4">No customers found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="card-footer">
      {{ $customers->links() }}
    </div>
  </div>
@endsection

@section('page-script')
  @if ($canExportCustomers)
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        const boxes = [...document.querySelectorAll('.customer-select')];
        const selectAll = document.getElementById('select-all-customers');
        selectAll?.addEventListener('change', () => boxes.forEach(box => box.checked = selectAll.checked));

        document.querySelectorAll('.selected-export').forEach(link => {
          link.addEventListener('click', event => {
            event.preventDefault();
            const ids = boxes.filter(box => box.checked).map(box => box.value);
            if (!ids.length) {
              window.alert('Select at least one customer to export.');
              return;
            }

            const format = link.dataset.format;
            const base = @json(route($rolePrefix . '.customers.export', array_merge($branchParam, ['format' => '__FORMAT__'])));
            window.location.href = base.replace('__FORMAT__', format) + '?scope=selected&selected_ids=' + encodeURIComponent(ids.join(','));
          });
        });
      });
    </script>
  @endif
@endsection
