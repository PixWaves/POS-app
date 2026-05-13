@extends('layouts/layoutMaster')

@section('title', 'Proforma Invoice #{{ $proformaInvoice->document_no }}')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('content')
  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')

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

        $status = strtolower($proformaInvoice->status ?? 'draft');
        $statusClass = match ($status) {
            'sent' => 'bg-label-info',
            'accepted' => 'bg-label-success',
            'rejected' => 'bg-label-danger',
            'expired' => 'bg-label-warning',
            'converted' => 'bg-label-primary',
            default => 'bg-label-secondary',
        };
        $routeBranch = request()->route('branch');
        $routeParams = $routeBranch
            ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
            : [];
        $proformaRouteParams = array_merge($routeParams, ['proformaInvoice' => $proformaInvoice->id]);
        $customerState = strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($proformaInvoice->customer_state ?? ''))));
        $storedTaxLabel = strtoupper(trim((string) ($proformaInvoice->tax_label ?? '')));
        $proformaTaxLabel =
            $customerState === 'TN' || $customerState === 'TAMILNADU' || str_contains($customerState, 'TAMIL NADU')
            || ($customerState === '' && in_array($storedTaxLabel, ['GST', 'CGST/SGST'], true))
                ? 'GST'
                : 'IGST';
      @endphp

      <div class="card mb-6">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div>
            <h4 class="mb-1">Proforma Invoice #{{ $proformaInvoice->document_no }}</h4>
            <span class="badge {{ $statusClass }}">{{ ucfirst($proformaInvoice->status ?? 'draft') }}</span>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route($rolePrefix . '.proforma.print', $proformaRouteParams) }}" target="_blank"
              class="btn btn-sm btn-label-dark"><i class="icon-base ti tabler-printer me-1"></i>Print</a>

            <a href="{{ route($rolePrefix . '.proforma.pdf', $proformaRouteParams) }}"
              class="btn btn-sm btn-label-danger"><i class="icon-base ti tabler-file-type-pdf me-1"></i>PDF</a>

            @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.email'))
              <form method="POST" action="{{ route($rolePrefix . '.proforma.email', $proformaRouteParams) }}"
                class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-label-warning">
                  <i class="icon-base ti tabler-mail me-1"></i>Email
                </button>
              </form>
            @endif

            @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.edit'))
              <a href="{{ route($rolePrefix . '.proforma.edit', $proformaRouteParams) }}"
                class="btn btn-sm btn-primary"><i class="icon-base ti tabler-edit me-1"></i>Edit</a>
            @endif

            @if ($status !== 'converted' && \Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.move-to-invoice'))
              <form method="POST" action="{{ route($rolePrefix . '.proforma.move-to-invoice', $proformaRouteParams) }}"
                class="move-to-invoice-form d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-success">
                  <i class="icon-base ti tabler-file-invoice me-1"></i>Move to Tax Invoice
                </button>
              </form>
            @endif

            @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.destroy'))
              <form method="POST" action="{{ route($rolePrefix . '.proforma.destroy', $proformaRouteParams) }}"
                class="delete-proforma-form d-inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-danger">
                  <i class="icon-base ti tabler-trash me-1"></i>Delete
                </button>
              </form>
            @endif
          </div>
        </div>

        <div class="card-body">
          <div class="row g-5 mb-5">
            <div class="col-md-4">
              <h6 class="mb-3">Document Details</h6>
              <p class="mb-1"><strong>Date:</strong>
                {{ \Carbon\Carbon::parse($proformaInvoice->document_date)->format('d/m/Y') }}</p>
              <p class="mb-1"><strong>Validity:</strong>
                {{ $proformaInvoice->expiry_date ? \Carbon\Carbon::parse($proformaInvoice->expiry_date)->format('d/m/Y') : '-' }}
              </p>
              <p class="mb-1"><strong>Place of Supply:</strong> {{ $proformaInvoice->customer_state ?: 'Tamil Nadu' }}
              </p>
            </div>

            <div class="col-md-4">
              <h6 class="mb-3">Customer Details</h6>
              <p class="mb-1"><strong>Name:</strong> {{ $proformaInvoice->customer_name ?: '-' }}</p>
              <p class="mb-1"><strong>Phone:</strong> {{ $proformaInvoice->customer_phone ?: '-' }}</p>
              <p class="mb-1"><strong>Email:</strong> {{ $proformaInvoice->customer_email ?: '-' }}</p>
              <p class="mb-1"><strong>GSTIN:</strong> {{ $proformaInvoice->customer_gstin ?: '-' }}</p>
            </div>

            <div class="col-md-4">
              <h6 class="mb-3">Addresses</h6>
              <p class="mb-2"><strong>Billing:</strong><br>{{ $proformaInvoice->billing_address ?: '-' }}</p>
              <p class="mb-0"><strong>Shipping:</strong><br>{{ $proformaInvoice->shipping_address ?: '-' }}</p>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Item</th>
                  <th>Model No</th>
                  <th>HSN</th>
                  <th class="text-end">Qty</th>
                  <th class="text-end">Rate</th>
                  <th class="text-end">Discount %</th>
                  <th class="text-end">Taxable Value</th>
                  <th class="text-end">Tax %</th>
                  <th class="text-end">Amount</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($proformaInvoice->items as $index => $item)
                  <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                      {{ $item->item_name }}
                      @if ($item->description)
                        <br><small>{{ $item->description }}</small>
                      @endif
                    </td>
                    <td>{{ $item->model_number ?: '-' }}</td>
                    <td>{{ $item->hsn_code ?: '-' }}</td>
                    <td class="text-end">{{ number_format((float) $item->qty, 0) }}</td>
                    <td class="text-end">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="text-end">{{ number_format((float) $item->discount_percent, 0) }}%</td>
                    <td class="text-end">{{ number_format((float) $item->taxable_value, 2) }}</td>
                    <td class="text-end">{{ number_format((float) $item->tax_percent, 0) }}%</td>
                    <td class="text-end">{{ number_format((float) $item->line_total, 2) }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="row justify-content-end mt-4">
            <div class="col-md-5">
              <table class="table table-sm">
                <tr>
                  <th>Subtotal</th>
                  <td class="text-end">₹ {{ number_format((float) $proformaInvoice->subtotal, 2) }}</td>
                </tr>
                <tr>
                  <th>Discount</th>
                  <td class="text-end">- ₹ {{ number_format((float) $proformaInvoice->discount_total, 2) }}</td>
                </tr>
                <tr>
                  <th>{{ $proformaTaxLabel }} Total</th>
                  <td class="text-end">₹ {{ number_format((float) $proformaInvoice->tax_total, 2) }}</td>
                </tr>
                <tr>
                  <th>Grand Total</th>
                  <td class="text-end"><strong>₹ {{ number_format((float) $proformaInvoice->grand_total, 2) }}</strong>
                  </td>
                </tr>
                <tr>
                  <th>Amount in Words</th>
                  <td class="text-end">{{ $proformaInvoice->amount_in_words ?: '-' }}</td>
                </tr>
              </table>
            </div>
          </div>

          <div class="mt-5">
            <h5>Terms and Conditions</h5>
            {!! nl2br(e($proformaInvoice->terms ?: 'No terms added.')) !!}
          </div>

          <div class="mt-4">
            <h5>Bank Details</h5>
            <p class="mb-0">
              <strong>Name:</strong> {{ $proformaInvoice->bank_account_name ?: '-' }}<br>
              <strong>Bank:</strong> {{ $proformaInvoice->bank_name ?: '-' }}<br>
              <strong>A/c No:</strong> {{ $proformaInvoice->bank_account_no ?: '-' }}<br>
              <strong>IFSC:</strong> {{ $proformaInvoice->bank_ifsc ?: '-' }}<br>
              <strong>UPI:</strong> {{ $proformaInvoice->upi_id ?: '-' }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const pendingForms = new WeakSet();

      function submitOnce(form) {
        if (pendingForms.has(form)) {
          Swal.fire({
            icon: 'warning',
            title: 'Already processing',
            text: 'Please wait for the current action to finish.'
          });
          return;
        }

        pendingForms.add(form);
        form.querySelectorAll('button[type="submit"]').forEach(button => {
          button.disabled = true;
        });
        HTMLFormElement.prototype.submit.call(form);
      }

      document.querySelectorAll('.move-to-invoice-form').forEach(form => {
        form.addEventListener('submit', function(e) {
          e.preventDefault();
          Swal.fire({
            title: 'Move to tax invoice?',
            text: 'This will open invoice create page with customer and items prefilled. Stock will reduce only after invoice save.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, continue',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
              confirmButton: 'btn btn-success me-2',
              cancelButton: 'btn btn-label-secondary'
            },
            buttonsStyling: false,
          }).then((result) => {
            if (result.isConfirmed) submitOnce(form);
          });
        });
      });

      document.querySelectorAll('.delete-proforma-form').forEach(form => {
        form.addEventListener('submit', function(e) {
          e.preventDefault();
          Swal.fire({
            title: 'Delete this proforma?',
            text: 'This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
              confirmButton: 'btn btn-danger me-2',
              cancelButton: 'btn btn-label-secondary'
            },
            buttonsStyling: false,
          }).then((result) => {
            if (result.isConfirmed) submitOnce(form);
          });
        });
      });
    });
  </script>
@endsection
