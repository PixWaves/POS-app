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

        $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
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
        $convertedInvoice = $proformaInvoice->convertedInvoice;
        $customerState = strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($proformaInvoice->customer_state ?? ''))));
        $storedTaxLabel = strtoupper(trim((string) ($proformaInvoice->tax_label ?? '')));
        $proformaTaxLabel =
            $customerState === 'TN' || $customerState === 'TAMILNADU' || str_contains($customerState, 'TAMIL NADU')
            || ($customerState === '' && in_array($storedTaxLabel, ['GST', 'CGST/SGST'], true))
                ? 'GST'
                : 'IGST';
        $money = fn ($value) => \App\Support\MoneyFormat::display($value);
        $isDomesticDocument = $proformaInvoice->items->isNotEmpty() && $proformaInvoice->items->every(
            fn ($item) => strtolower((string) ($item->product_type ?: ($item->product?->invoice_group ?: 'professional'))) === 'domestic'
        );
        $displayPricing = $proformaInvoice->items->map(
            fn ($item) => \App\Support\InvoiceItemDisplay::pricing($item, false)
        );
        $displaySubtotal = $isDomesticDocument
            ? (float) $displayPricing->sum('gross_amount')
            : (float) ($proformaInvoice->subtotal ?? 0);
        $displayDiscountTotal = $isDomesticDocument
            ? (float) $displayPricing->sum('discount_amount')
            : (float) ($proformaInvoice->discount_total ?? 0);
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

            <a href="#edit-history" class="btn btn-sm btn-label-secondary">
              <i class="icon-base ti tabler-history me-1"></i>Edit History
            </a>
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
              <p class="mb-1"><strong>Created By:</strong> {{ $proformaInvoice->creator?->name ?: '-' }}</p>
              <p class="mb-1"><strong>Format:</strong> {{ ucfirst($proformaInvoice->invoice_format ?: 'professional') }}</p>
              <p class="mb-1"><strong>Payment Mode:</strong> {{ $proformaInvoice->payment_mode ?: '-' }}</p>
              @if (strtoupper((string) $proformaInvoice->payment_mode) === 'CREDIT')
                <p class="mb-1"><strong>Credit Period:</strong> {{ (int) $proformaInvoice->credit_period_days }} days</p>
              @endif
              <p class="mb-1"><strong>Warranty Letter:</strong> {{ $proformaInvoice->attach_warranty_letter ? 'Master letter attached' : ($proformaInvoice->warrantyAttachments->isNotEmpty() ? $proformaInvoice->warrantyAttachments->count().' PDF file(s)' : 'Not attached') }}</p>
              <p class="mb-1"><strong>Created At:</strong>
                {{ $proformaInvoice->created_at ? $proformaInvoice->created_at->format('d/m/Y h:i A') : '-' }}</p>
            </div>

            <div class="col-md-4">
              <h6 class="mb-3">Customer Details</h6>
              <p class="mb-1"><strong>Name:</strong> {{ $proformaInvoice->customer_name ?: '-' }}</p>
              <p class="mb-1"><strong>Phone:</strong> {{ $proformaInvoice->customer_phone ?: '-' }}</p>
              <p class="mb-1"><strong>Email:</strong> {{ $proformaInvoice->customer_email ?: '-' }}</p>
              <p class="mb-1"><strong>GSTIN:</strong> {{ $proformaInvoice->customer_gstin ?: '-' }}</p>
              <p class="mb-1"><strong>Marketer ID:</strong> {{ $proformaInvoice->marketer_id ?: '-' }}</p>
              <p class="mb-1"><strong>Sales Person:</strong> {{ $proformaInvoice->marketingPerson?->name ?: ($proformaInvoice->marketing_person_name ?: '-') }}</p>
              <p class="mb-1"><strong>Lead Source:</strong> {{ $proformaInvoice->lead_source ?: '-' }}</p>
            </div>

            <div class="col-md-4">
              <h6 class="mb-3">Addresses</h6>
              <p class="mb-2"><strong>Billing:</strong><br>{{ $proformaInvoice->billing_address ?: '-' }}</p>
              <p class="mb-0"><strong>Shipping:</strong><br>{{ $proformaInvoice->shipping_address ?: '-' }}</p>
              @if (filled($proformaInvoice->dispatch_from_address))
                <p class="mb-0 mt-3"><strong>Dispatch From:</strong><br>{{ $proformaInvoice->dispatch_from_address }}</p>
              @endif
              @if (filled($proformaInvoice->dispatch_address))
                <p class="mb-0 mt-3"><strong>Dispatch To:</strong><br>{{ $proformaInvoice->dispatch_address }}</p>
              @endif
              <p class="mb-0 mt-3"><strong>Converted Tax Invoice:</strong><br>
                @if ($convertedInvoice && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.show'))
                  <a href="{{ route($rolePrefix . '.invoices.show', array_merge($routeParams, ['invoice' => $convertedInvoice->id])) }}">
                    {{ $convertedInvoice->document_no }}
                  </a>
                @else
                  -
                @endif
              </p>
              <div class="mt-3">
                <strong>Issuing Branch:</strong><br>
                {{ $proformaInvoice->branch?->name ?: '-' }}<br>
                {{ $proformaInvoice->branch?->address ?: '-' }}<br>
                Phone: {{ $proformaInvoice->branch?->phone ?: '-' }}<br>
                Email: {{ $proformaInvoice->branch?->email ?: '-' }}
              </div>
            </div>
          </div>

          @if ($proformaInvoice->warrantyAttachments->isNotEmpty())
            <div class="card border shadow-none mb-5">
              <div class="card-header border-bottom"><h5 class="mb-0">Warranty Attachments</h5></div>
              <div class="list-group list-group-flush">
                @foreach ($proformaInvoice->warrantyAttachments as $attachment)
                  <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
                    <span><i class="icon-base ti tabler-file-type-pdf text-danger me-2"></i>{{ $attachment->original_name }}</span>
                    <span class="text-nowrap"><a class="me-3" target="_blank" href="{{ route('document-attachments.download', ['attachment' => $attachment->id, 'inline' => 1]) }}">View</a><a href="{{ route('document-attachments.download', $attachment) }}">Download</a></span>
                  </div>
                @endforeach
              </div>
            </div>
          @endif

          <div class="table-responsive">
            <table class="table table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Item</th>
                  <th>Model No</th>
                  <th>HSN</th>
                  <th class="text-end">Qty</th>
                  <th>Product Type</th>
                  <th>Price Type</th>
                  @if ($isDomesticDocument)<th class="text-end">MRP</th>@endif
                  <th class="text-end">Unit Price</th>
                  @if ($isDomesticDocument)<th class="text-end">Discount %</th>@endif
                  <th class="text-end">Taxable Value</th>
                  <th class="text-end">Tax %</th>
                  <th class="text-end">Amount</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($proformaInvoice->items as $index => $item)
                  @php($linePricing = \App\Support\InvoiceItemDisplay::pricing($item, false))
                  <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                      <div class="fw-semibold">{{ $item->item_name }}</div>
                      <small class="text-muted">Unit Price: {{ $money($linePricing['unit_price']) }}</small>
                      @if ($item->description)
                        <br><small>{{ $item->description }}</small>
                      @endif
                    </td>
                    <td>{{ $item->model_number ?: '-' }}</td>
                    <td>{{ $item->hsn_code ?: '-' }}</td>
                    <td class="text-end">{{ number_format((float) $item->qty, 0) }}</td>
                    <td>{{ ucfirst($item->product_type ?: 'professional') }}</td>
                    <td>{{ \App\Services\ProductPriceService::TYPES[$item->price_type ?? 'listing_price'] ?? 'Listing Price' }}</td>
                    @if ($isDomesticDocument)<td class="text-end">{{ $money($linePricing['mrp']) }}</td>@endif
                    <td class="text-end">{{ $money($linePricing['unit_price']) }}</td>
                    @if ($isDomesticDocument)<td class="text-end">{{ $money($linePricing['discount_percent']) }}%</td>@endif
                    <td class="text-end">{{ $money($item->taxable_value) }}</td>
                    <td class="text-end">{{ number_format((float) $item->tax_percent, 0) }}%</td>
                    <td class="text-end">{{ $money($item->line_total) }}</td>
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
                  <td class="text-end">{{ $currencySymbol }} {{ number_format($displaySubtotal, 2) }}</td>
                </tr>
                <tr>
                  <th>Total Discount Amount</th>
                  <td class="text-end">- {{ $currencySymbol }} {{ number_format($displayDiscountTotal, 2) }}</td>
                </tr>
                <tr>
                  <th>Taxable Amount</th>
                  <td class="text-end">{{ $currencySymbol }} {{ number_format($proformaInvoice->items->sum(fn ($item) => (float) ($item->taxable_value ?? 0)), 2) }}</td>
                </tr>
                @if ((float) ($proformaInvoice->cash_discount ?? 0) > 0)
                  <tr>
                    <th class="fw-normal">Cash Discount</th>
                    <td class="text-end">- {{ $currencySymbol }} {{ number_format((float) $proformaInvoice->cash_discount, 2) }}</td>
                  </tr>
                @endif
                <tr>
                  <th>{{ $proformaTaxLabel }} Total</th>
                  <td class="text-end">{{ $currencySymbol }} {{ number_format((float) $proformaInvoice->tax_total, 2) }}</td>
                </tr>
                @if ((float) ($proformaInvoice->installation_charge ?? 0) > 0)
                  <tr>
                    <th>Installation Charges</th>
                    <td class="text-end">{{ $currencySymbol }} {{ number_format((float) $proformaInvoice->installation_charge, 2) }}</td>
                  </tr>
                @endif
                @if ((float) ($proformaInvoice->transport_charge ?? 0) > 0)
                  <tr>
                    <th>Transport Charges</th>
                    <td class="text-end">{{ $currencySymbol }} {{ number_format((float) $proformaInvoice->transport_charge, 2) }}</td>
                  </tr>
                @endif
                @if ((float) ($proformaInvoice->courier_charge ?? 0) > 0)
                  <tr>
                    <th>Courier Charges</th>
                    <td class="text-end">{{ $currencySymbol }} {{ number_format((float) $proformaInvoice->courier_charge, 2) }}</td>
                  </tr>
                @endif
                @if ((float) ($proformaInvoice->freight_charge ?? 0) > 0)
                  <tr><th>Freight Charges</th><td class="text-end">{{ $currencySymbol }} {{ number_format((float) $proformaInvoice->freight_charge, 2) }}</td></tr>
                @endif
                @if ((float) ($proformaInvoice->packing_charge ?? 0) > 0)
                  <tr><th>Packing Charges</th><td class="text-end">{{ $currencySymbol }} {{ number_format((float) $proformaInvoice->packing_charge, 2) }}</td></tr>
                @endif
                <tr>
                  <th>Round Off</th>
                  <td class="text-end">{{ $currencySymbol }} {{ number_format((float) $proformaInvoice->round_off, 2) }}</td>
                </tr>
                <tr>
                  <th>Grand Total</th>
                  <td class="text-end"><strong>{{ $currencySymbol }} {{ number_format((float) $proformaInvoice->grand_total, 2) }}</strong>
                  </td>
                </tr>
                <tr><th>Received Amount</th><td class="text-end">{{ $currencySymbol }} {{ number_format((float) ($proformaInvoice->paid_amount ?? 0), 2) }}</td></tr>
                <tr><th>Balance Amount</th><td class="text-end">{{ $currencySymbol }} {{ number_format(max((float) $proformaInvoice->grand_total - (float) ($proformaInvoice->paid_amount ?? 0), 0), 2) }}</td></tr>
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

      @include('admin.partials.document-edit-log', [
        'editLogs' => $editLogs ?? collect(),
        'currencySymbol' => $currencySymbol,
      ])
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
