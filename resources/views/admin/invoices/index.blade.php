@extends('layouts/layoutMaster')

@section('title', 'Invoices')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/moment/moment.js', 'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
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

    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $totalInvoices = $invoices->total() ?? $invoices->count();
    $clientCount = $invoices->pluck('customer_name')->filter()->unique()->count();
    $paidTotal = $invoices->sum(fn($inv) => (float) ($inv->paid_amount ?? 0));
    $unpaidTotal = $invoices->sum(fn($inv) => (float) ($inv->pending_amount ?? 0));
    $balanceTotal = $unpaidTotal;
    $creditTotal = $invoices->where('payment_mode', 'CREDIT')->sum(fn($inv) => (float) ($inv->grand_total ?? 0));
    $routeBranch = request()->route('branch');
    $baseRouteParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];
    $selectedBranchParams = request()->filled('branch') ? ['branch' => request('branch')] : $baseRouteParams;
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
                      <h5 class="mb-0">{{ $totalInvoices }}</h5>
                      <small>Invoices</small>
                    </div>
                  </div>
                </div>

                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-success me-4 p-2">
                      <i class="icon-base ti tabler-receipt-rupee icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0">{{ $currencySymbol }}{{ number_format($paidTotal, 0) }}</h5>
                      <small>Paid</small>
                    </div>
                  </div>
                </div>

                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-danger me-4 p-2">
                      <i class="icon-base ti tabler-cash-banknote-off icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0">{{ $currencySymbol }}{{ number_format($unpaidTotal, 0) }}</h5>
                      <small>Unpaid</small>
                    </div>
                  </div>
                </div>

                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-warning me-4 p-2">
                      <i class="icon-base ti tabler-wallet icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0">{{ $currencySymbol }}{{ number_format($balanceTotal, 0) }}</h5>
                      <small>Balance</small>
                    </div>
                  </div>
                </div>

                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-secondary me-4 p-2">
                      <i class="icon-base ti tabler-moneybag-plus icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0">{{ $currencySymbol }}{{ number_format($creditTotal, 0) }}</h5>
                      <small>Credit</small>
                    </div>
                  </div>
                </div>
              </div>

              @if (isset($branches) && $branches->count() && !in_array($rolePrefix, ['billing', 'sales', 'store-manager', 'crm', 'delivery'], true))
                <form method="GET" action="{{ route($rolePrefix . '.invoices.index', $baseRouteParams) }}" class="row g-3 mt-4">
                  <div class="col-md-4 col-lg-3">
                    <label class="form-label">Filter by Branch</label>
                    <select name="branch" class="form-select" onchange="this.form.submit()">
                      <option value="">All Branches</option>
                      @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}"
                          {{ (string) request('branch') === (string) $branch->id ? 'selected' : '' }}>
                          {{ $branch->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </form>
              @endif
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div>
            <h4 class="mb-1">Invoice List</h4>
            <p class="mb-0 text-body-secondary">Manage all invoices</p>
          </div>

          @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.create'))
            <a href="{{ route($rolePrefix . '.invoices.create', $selectedBranchParams) }}" class="btn btn-primary">
              <i class="icon-base ti tabler-plus me-1"></i> Create Invoice
            </a>
          @endif
        </div>

        <div class="card-datatable table-responsive">
          <table class="table border-top align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>Invoice No</th>
                <th>Customer</th>
                <th>Branch</th>
                <th>Date</th>
                <th>Payment Mode</th>
                <th>Status</th>
                <th>Payment Status</th>
                <th class="text-end">Grand Total</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Balance</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($invoices as $index => $invoice)
                @php
                  $docStatus = strtolower($invoice->status ?? 'draft');
                  $docStatusClass = match ($docStatus) {
                      'paid' => 'bg-label-success',
                      'sent' => 'bg-label-info',
                      'cancelled' => 'bg-label-danger',
                      'draft' => 'bg-label-secondary',
                      default => 'bg-label-warning',
                  };

                  $paymentStatus = strtolower($invoice->payment_status ?? 'unpaid');
                  $paymentStatusClass = match ($paymentStatus) {
                      'paid' => 'bg-label-success',
                      'partial' => 'bg-label-warning',
                      default => 'bg-label-danger',
                  };
                @endphp

                <tr>
                  <td>{{ $invoices->firstItem() + $index }}</td>

                  <td>
                    <a href="{{ route($rolePrefix . '.invoices.show', array_merge($baseRouteParams, ['invoice' => $invoice->id])) }}" class="fw-semibold text-heading">
                      {{ $invoice->document_no ?? '-' }}
                    </a>
                  </td>

                  <td>
                    <div class="d-flex flex-column">
                      <span class="fw-medium text-heading">{{ $invoice->customer_name ?? '-' }}</span>
                      <small class="text-body-secondary">{{ $invoice->customer_phone ?? '-' }}</small>
                    </div>
                  </td>

                  <td>{{ $invoice->branch->name ?? '-' }}</td>

                  <td>
                    {{ !empty($invoice->document_date) ? \Carbon\Carbon::parse($invoice->document_date)->format('d/m/Y') : '-' }}
                  </td>

                  <td>
                    <span class="badge bg-label-primary">{{ $invoice->payment_mode ?? '-' }}</span>
                  </td>

                  <td>
                    <span class="badge {{ $docStatusClass }}">{{ ucfirst($invoice->status ?? 'draft') }}</span>
                  </td>

                  <td>
                    <span
                      class="badge {{ $paymentStatusClass }}">{{ ucfirst($invoice->payment_status ?? 'unpaid') }}</span>
                  </td>

                  <td class="text-end fw-semibold">{{ $currencySymbol }}{{ number_format((float) ($invoice->grand_total ?? 0), 0) }}</td>
                  <td class="text-end text-success">{{ $currencySymbol }}{{ number_format((float) ($invoice->paid_amount ?? 0), 0) }}</td>
                  <td class="text-end text-danger">{{ $currencySymbol }}{{ number_format((float) ($invoice->pending_amount ?? 0), 0) }}</td>

                  <td class="text-center">
                    <div class="d-flex flex-wrap justify-content-center gap-1">
                      <a href="{{ route($rolePrefix . '.invoices.show', array_merge($baseRouteParams, ['invoice' => $invoice->id])) }}"
                        class="btn btn-sm btn-icon btn-label-info" title="View">
                        <i class="icon-base ti tabler-eye"></i>
                      </a>
                      <a href="{{ route($rolePrefix . '.invoices.show', array_merge($baseRouteParams, ['invoice' => $invoice->id])) }}#edit-history"
                        class="btn btn-sm btn-icon btn-label-secondary" title="Edit History">
                        <i class="icon-base ti tabler-history"></i>
                      </a>

                      @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.edit'))
                        <a href="{{ route($rolePrefix . '.invoices.edit', array_merge($baseRouteParams, ['invoice' => $invoice->id])) }}"
                          class="btn btn-sm btn-icon btn-label-primary" title="Edit">
                          <i class="icon-base ti tabler-edit"></i>
                        </a>
                      @endif

                      <a href="{{ route($rolePrefix . '.invoices.print', array_merge($baseRouteParams, ['invoice' => $invoice->id])) }}" target="_blank"
                        class="btn btn-sm btn-icon btn-label-dark" title="Print">
                        <i class="icon-base ti tabler-printer"></i>
                      </a>

                      <a href="{{ route($rolePrefix . '.invoices.pdf', array_merge($baseRouteParams, ['invoice' => $invoice->id])) }}"
                        class="btn btn-sm btn-icon btn-label-danger" title="PDF">
                        <i class="icon-base ti tabler-file-type-pdf"></i>
                      </a>

                      @if (!empty($invoice->customer_email) && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.email'))
                        <form action="{{ route($rolePrefix . '.invoices.email', array_merge($baseRouteParams, ['invoice' => $invoice->id])) }}" method="POST"
                          class="d-inline">
                          @csrf
                          <button type="submit" class="btn btn-sm btn-icon btn-label-success" title="Send Mail">
                            <i class="icon-base ti tabler-mail"></i>
                          </button>
                        </form>
                      @endif

                      @if ($rolePrefix === 'admin')
                        <form action="{{ route('admin.invoices.destroy', ['invoice' => $invoice->id]) }}" method="POST"
                          class="d-inline js-admin-invoice-delete" data-document-no="{{ $invoice->document_no }}">
                          @csrf
                          @method('DELETE')
                          <input type="hidden" name="deletion_reason" value="">
                          <button type="submit" class="btn btn-sm btn-icon btn-label-danger" title="Delete">
                            <i class="icon-base ti tabler-trash"></i>
                          </button>
                        </form>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="12" class="text-center text-body-secondary py-4">
                    No invoices found.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if (method_exists($invoices, 'links'))
          <div class="card-body border-top">
            {{ $invoices->appends(request()->query())->links() }}
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      document.querySelectorAll('.js-admin-invoice-delete').forEach(form => {
        form.addEventListener('submit', async event => {
          event.preventDefault();
          const documentNo = form.dataset.documentNo || 'this invoice';
          let reason = '';

          if (typeof Swal !== 'undefined') {
            const result = await Swal.fire({
              title: 'Delete tax invoice?',
              text: `${documentNo} will be soft deleted and deducted stock will be restored.`,
              icon: 'warning',
              input: 'textarea',
              inputLabel: 'Deletion reason (required)',
              inputPlaceholder: 'Enter the reason for deleting this invoice',
              showCancelButton: true,
              confirmButtonText: 'Delete invoice',
              confirmButtonColor: '#d33',
              inputValidator: value => value && value.trim() ? undefined : 'A deletion reason is required.'
            });
            if (!result.isConfirmed) return;
            reason = String(result.value || '').trim();
          } else {
            if (!window.confirm(`Delete ${documentNo} and restore its deducted stock?`)) return;
            reason = String(window.prompt('Deletion reason (required):') || '').trim();
            if (!reason) {
              window.alert('A deletion reason is required.');
              return;
            }
          }

          form.querySelector('[name="deletion_reason"]').value = reason;
          HTMLFormElement.prototype.submit.call(form);
        });
      });
    });
  </script>
@endsection
