@extends('layouts/layoutMaster')

@section('title', 'Proforma Invoices')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/moment/moment.js', 'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'])
@endsection

@section('content')
  @php
    if (auth()->user()->hasRole('Auditor')) {
        $rolePrefix = 'auditor';
    } elseif (auth()->user()->hasRole('Billing')) {
        $rolePrefix = 'billing';
    } elseif (auth()->user()->hasRole('Sales')) {
        $rolePrefix = 'sales';
    } elseif (auth()->user()->hasRole('Store Manager')) {
        $rolePrefix = 'store-manager';
    } elseif (auth()->user()->hasRole('Directors')) {
        $rolePrefix = 'directors';
    } elseif (auth()->user()->hasRole('Accounts')) {
        $rolePrefix = 'accounts';
    } elseif (auth()->user()->hasRole('CRM')) {
        $rolePrefix = 'crm';
    } elseif (auth()->user()->hasRole('Delivery')) {
        $rolePrefix = 'delivery';
    } else {
        $rolePrefix = 'admin';
    }

    $selectedBranchId = request('branch');
    if (empty($selectedBranchId) && isset($branches) && $branches->count() === 1) {
        $selectedBranchId = $branches->first()->id;
    }

    $totalProforma = $proformaInvoices->total() ?? $proformaInvoices->count();
    $clientCount = $proformaInvoices->pluck('customer_name')->filter()->unique()->count();
    $totalAmount = $proformaInvoices->sum(fn($p) => (float) ($p->grand_total ?? 0));
    $acceptedAmount = $proformaInvoices->where('status', 'accepted')->sum(fn($p) => (float) ($p->grand_total ?? 0));
    $pendingAmount = $proformaInvoices
        ->whereIn('status', ['draft', 'sent'])
        ->sum(fn($p) => (float) ($p->grand_total ?? 0));
    $expiredAmount = $proformaInvoices->where('status', 'expired')->sum(fn($p) => (float) ($p->grand_total ?? 0));
    $routeBranch = request()->route('branch');
    $baseRouteParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];
    $selectedBranchParams = !empty($selectedBranchId) ? ['branch' => $selectedBranchId] : $baseRouteParams;
  @endphp

  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')

      <div class="card mb-6">
        <div class="card h-100">
          <div class="card-body d-flex align-items-end">
            <div class="w-100">
              <div class="row gy-3">
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-primary me-4 p-2">
                      <i class="icon-base ti tabler-users icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0">{{ $clientCount }}</h5>
                      <small>Clients</small>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-info me-4 p-2">
                      <i class="icon-base ti tabler-file-invoice icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0">{{ $totalProforma }}</h5>
                      <small>Proforma</small>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-success me-4 p-2">
                      <i class="icon-base ti tabler-receipt-rupee icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0">₹{{ number_format($totalAmount, 2) }}</h5>
                      <small>Total Amount</small>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-success me-4 p-2">
                      <i class="icon-base ti tabler-check icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0">₹{{ number_format($acceptedAmount, 2) }}</h5>
                      <small>Accepted</small>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-warning me-4 p-2">
                      <i class="icon-base ti tabler-clock icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0">₹{{ number_format($pendingAmount, 2) }}</h5>
                      <small>Pending</small>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-danger me-4 p-2">
                      <i class="icon-base ti tabler-alert-triangle icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0">₹{{ number_format($expiredAmount, 2) }}</h5>
                      <small>Expired</small>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div>
            <h4 class="mb-1">Proforma Invoices</h4>
            <p class="mb-0 text-body-secondary">Manage all branch-wise proforma invoices</p>
          </div>

          <div class="d-flex flex-wrap gap-2 align-items-center">
            @if (isset($branches) && $branches->count())
              <form method="GET" action="{{ route($rolePrefix . '.proforma.index', $baseRouteParams) }}"
                class="d-flex gap-2 align-items-center">
                <select name="branch" class="form-select" onchange="this.form.submit()" style="min-width:220px;">
                  <option value="">All Branches</option>
                  @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) $selectedBranchId === (string) $branch->id)>
                      {{ $branch->name }}
                    </option>
                  @endforeach
                </select>
                @if (request()->filled('search'))
                  <input type="hidden" name="search" value="{{ request('search') }}">
                @endif
              </form>
            @endif

            @if (!empty($selectedBranchId) && \Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.create'))
              <a href="{{ route($rolePrefix . '.proforma.create', ['branch' => $selectedBranchId]) }}"
                class="btn btn-primary">
                <i class="icon-base ti tabler-plus me-1"></i> Create Proforma
              </a>
            @else
              <button type="button" class="btn btn-primary" disabled>
                <i class="icon-base ti tabler-plus me-1"></i> Select Branch First
              </button>
            @endif
          </div>
        </div>

        <div class="card-body border-bottom">
          <form method="GET" action="{{ route($rolePrefix . '.proforma.index', $baseRouteParams) }}" class="row g-3">
            <div class="col-md-4">
              <input type="text" name="search" class="form-control"
                placeholder="Search document no / customer / phone" value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
              <select name="branch" class="form-select">
                <option value="">All Branches</option>
                @foreach ($branches ?? collect() as $branch)
                  <option value="{{ $branch->id }}" @selected((string) request('branch') === (string) $branch->id)>
                    {{ $branch->name }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-5 d-flex gap-2">
              <button type="submit" class="btn btn-outline-primary">Filter</button>
              <a href="{{ route($rolePrefix . '.proforma.index', $baseRouteParams) }}" class="btn btn-outline-secondary">Reset</a>
            </div>
          </form>
        </div>

        <div class="card-datatable table-responsive">
          <table class="table border-top align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>Document No</th>
                <th>Date</th>
                <th>Branch</th>
                <th>Customer</th>
                <th>Phone</th>
                <th>Status</th>
                <th class="text-end">Grand Total</th>
                <th class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($proformaInvoices as $index => $proformaInvoice)
                @php
                  $status = strtolower($proformaInvoice->status ?? 'draft');
                  $statusClass = match ($status) {
                      'sent' => 'bg-label-info',
                      'accepted' => 'bg-label-success',
                      'rejected' => 'bg-label-danger',
                      'expired' => 'bg-label-warning',
                      'converted' => 'bg-label-primary',
                      default => 'bg-label-secondary',
                  };
                @endphp

                <tr>
                  <td>{{ $proformaInvoices->firstItem() + $index }}</td>

                  <td>
                    <a href="{{ route($rolePrefix . '.proforma.show', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id])) }}"
                      class="fw-semibold text-heading">
                      {{ $proformaInvoice->document_no ?? '-' }}
                    </a>
                  </td>

                  <td>
                    {{ !empty($proformaInvoice->document_date) ? \Carbon\Carbon::parse($proformaInvoice->document_date)->format('d/m/Y') : '-' }}
                  </td>

                  <td>{{ $proformaInvoice->branch->name ?? '-' }}</td>
                  <td>{{ $proformaInvoice->customer_name ?: '-' }}</td>
                  <td>{{ $proformaInvoice->customer_phone ?: '-' }}</td>

                  <td>
                    <span class="badge {{ $statusClass }}">
                      {{ ucfirst($proformaInvoice->status ?? 'draft') }}
                    </span>
                  </td>

                  <td class="text-end fw-semibold">₹{{ number_format((float) ($proformaInvoice->grand_total ?? 0), 2) }}
                  </td>

                  <td class="text-center">
                    <div class="d-flex flex-wrap justify-content-center gap-1">
                      <a href="{{ route($rolePrefix . '.proforma.show', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id])) }}"
                        class="btn btn-sm btn-icon btn-label-info" title="View">
                        <i class="icon-base ti tabler-eye"></i>
                      </a>
                      @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.edit'))
                        <a href="{{ route($rolePrefix . '.proforma.edit', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id])) }}"
                          class="btn btn-sm btn-icon btn-label-primary" title="Edit">
                          <i class="icon-base ti tabler-edit"></i>
                        </a>
                      @endif
                      <a href="{{ route($rolePrefix . '.proforma.print', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id])) }}" target="_blank"
                        class="btn btn-sm btn-icon btn-label-dark" title="Print">
                        <i class="icon-base ti tabler-printer"></i>
                      </a>
                      <a href="{{ route($rolePrefix . '.proforma.pdf', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id])) }}"
                        class="btn btn-sm btn-icon btn-label-danger" title="PDF">
                        <i class="icon-base ti tabler-file-type-pdf"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="text-center text-body-secondary py-4">
                    No proforma invoices found.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if (method_exists($proformaInvoices, 'links'))
          <div class="card-body border-top">
            {{ $proformaInvoices->links() }}
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection
