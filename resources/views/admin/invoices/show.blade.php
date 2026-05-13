@extends('layouts/layoutMaster')

@section('title', 'Invoice Details')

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

    $isIntraState = strtoupper(trim($invoice->tax_label ?? 'IGST')) !== 'IGST';
    $routeBranch = request()->route('branch');
    $routeParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];
    $invoiceRouteParams = array_merge($routeParams, ['invoice' => $invoice->id]);
  @endphp

  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
          <h4 class="mb-1">Invoice Details</h4>
          <p class="mb-0 text-body-secondary">{{ $invoice->document_no }}</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
          <a href="{{ route($rolePrefix . '.invoices.index', $routeParams) }}" class="btn btn-label-secondary">Back</a>
          @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.edit'))
            <a href="{{ route($rolePrefix . '.invoices.edit', $invoiceRouteParams) }}" class="btn btn-primary">Edit</a>
          @endif
          <a href="{{ route($rolePrefix . '.invoices.print', $invoiceRouteParams) }}" class="btn btn-label-dark"
            target="_blank">Print</a>
          <a href="{{ route($rolePrefix . '.invoices.pdf', $invoiceRouteParams) }}" class="btn btn-label-secondary">PDF</a>

          @if (!empty($invoice->customer_email) && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.email'))
            <form action="{{ route($rolePrefix . '.invoices.email', $invoiceRouteParams) }}" method="POST" class="d-inline">
              @csrf
              <button type="submit" class="btn btn-label-success">Send Mail</button>
            </form>
          @endif

          @if (!empty($invoice->customer_phone) && $invoice->business?->whatsapp_enabled && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.whatsapp'))
            <form action="{{ route($rolePrefix . '.invoices.whatsapp', $invoiceRouteParams) }}" method="POST" class="d-inline">
              @csrf
              <button type="submit" class="btn btn-label-success">Send via WhatsApp</button>
            </form>
          @endif
        </div>
      </div>

      <div class="row g-6 mb-6">
        <div class="col-lg-4 col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Invoice Info</h5>
            </div>
            <div class="card-body">
              <table class="table table-borderless mb-0">
                <tr>
                  <th class="ps-0">Document No</th>
                  <td class="text-end pe-0">{{ $invoice->document_no ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">Invoice Date</th>
                  <td class="text-end pe-0">
                    {{ $invoice->document_date ? \Carbon\Carbon::parse($invoice->document_date)->format('d-m-Y') : '-' }}
                  </td>
                </tr>
                <tr>
                  <th class="ps-0">Due / Expiry Date</th>
                  <td class="text-end pe-0">
                    {{ $invoice->expiry_date ? \Carbon\Carbon::parse($invoice->expiry_date)->format('d-m-Y') : '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">Payment Mode</th>
                  <td class="text-end pe-0">{{ $invoice->payment_mode ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">Tax Type</th>
                  <td class="text-end pe-0">{{ $invoice->tax_label ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">Status</th>
                  <td class="text-end pe-0">
                    <span class="badge bg-label-primary">{{ ucfirst($invoice->status ?? 'draft') }}</span>
                  </td>
                </tr>
                <tr>
                  <th class="ps-0">Payment Status</th>
                  <td class="text-end pe-0">
                    @php
                      $paymentStatus = strtolower($invoice->payment_status ?? 'unpaid');
                      $statusClass = match ($paymentStatus) {
                          'paid' => 'success',
                          'partial' => 'warning',
                          default => 'danger',
                      };
                    @endphp
                    <span class="badge bg-label-{{ $statusClass }}">{{ ucfirst($paymentStatus) }}</span>
                  </td>
                </tr>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-4 col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Customer Info</h5>
            </div>
            <div class="card-body">
              <table class="table table-borderless mb-0">
                <tr>
                  <th class="ps-0">Dealer</th>
                  <td class="text-end pe-0">
                    {{ $invoice->dealer?->business_name ? $invoice->dealer->dealer_code . ' - ' . $invoice->dealer->business_name : '-' }}
                  </td>
                </tr>
                <tr>
                  <th class="ps-0">Name</th>
                  <td class="text-end pe-0">{{ $invoice->customer_name ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">Email</th>
                  <td class="text-end pe-0">{{ $invoice->customer_email ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">Phone</th>
                  <td class="text-end pe-0">{{ $invoice->customer_phone ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">GSTIN</th>
                  <td class="text-end pe-0">{{ $invoice->customer_gstin ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">PAN</th>
                  <td class="text-end pe-0">{{ $invoice->customer_pan ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">State</th>
                  <td class="text-end pe-0">{{ $invoice->customer_state ?? '-' }}</td>
                </tr>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-4 col-md-12">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Branch Info</h5>
            </div>
            <div class="card-body">
              <table class="table table-borderless mb-0">
                <tr>
                  <th class="ps-0">Branch</th>
                  <td class="text-end pe-0">{{ $invoice->branch->name ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">Phone</th>
                  <td class="text-end pe-0">{{ $invoice->branch->phone ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">Email</th>
                  <td class="text-end pe-0">{{ $invoice->branch->email ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">Address</th>
                  <td class="text-end pe-0">{{ $invoice->branch->address ?? '-' }}</td>
                </tr>
                <tr>
                  <th class="ps-0">GST</th>
                  <td class="text-end pe-0">{{ $invoice->branch->gst_no ?? '-' }}</td>
                </tr>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-6 mb-6">
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Billing Address</h5>
            </div>
            <div class="card-body">
              {!! nl2br(e($invoice->billing_address ?: '-')) !!}
            </div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Shipping Address</h5>
            </div>
            <div class="card-body">
              <div class="mb-2"><strong>Shipping Name:</strong>
                {{ $invoice->shipping_name ?: ($invoice->customer_name ?: '-') }}</div>
              {!! nl2br(e($invoice->shipping_address ?: ($invoice->billing_address ?: '-'))) !!}
            </div>
          </div>
        </div>
      </div>

      <div class="card mb-6">
        <div class="card-header border-bottom">
          <h5 class="mb-0">Invoice Items</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Item Name</th>
                  <th>Model No</th>
                  <th>HSN</th>
                  <th class="text-end">Qty</th>
                  <th class="text-end">Rate</th>
                  <th class="text-end">Discount %</th>
                  <th class="text-end">Discount Amt</th>
                  <th class="text-end">Tax %</th>
                  <th class="text-end">Tax Amt</th>
                  <th class="text-end">Line Total</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($invoice->items as $index => $item)
                  <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->item_name ?? '-' }}</td>
                    <td>{{ $item->model_number ?? '-' }}</td>
                    <td>{{ $item->hsn_code ?? '-' }}</td>
                    <td class="text-end">{{ number_format((float) $item->qty, 0) }}</td>
                    <td class="text-end">{{ number_format((float) ($item->unit_price ?? $item->rate), 0) }}</td>
                    <td class="text-end">{{ number_format((float) ($item->discount_percent ?? 0), 0) }}</td>
                    <td class="text-end">{{ number_format((float) ($item->discount_amount ?? 0), 0) }}</td>
                    <td class="text-end">{{ number_format((float) ($item->tax_percent ?? 0), 0) }}</td>
                    <td class="text-end">{{ number_format((float) ($item->tax_amount ?? 0), 0) }}</td>
                    <td class="text-end fw-semibold">{{ number_format((float) ($item->line_total ?? 0), 0) }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="11" class="text-center text-muted">No items found.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          @if ($invoice->items->count())
            <div class="row justify-content-end mt-4">
              <div class="col-md-4">
                <table class="table table-bordered">
                  <tr>
                    <th>Subtotal</th>
                    <td class="text-end">{{ number_format((float) $invoice->subtotal, 0) }}</td>
                  </tr>
                  <tr>
                    <th>Discount</th>
                    <td class="text-end">{{ number_format((float) $invoice->discount_total, 0) }}</td>
                  </tr>
                  <tr>
                    <th>Taxable Amount</th>
                    <td class="text-end">
                      {{ number_format((float) $invoice->subtotal - (float) $invoice->discount_total, 0) }}</td>
                  </tr>

                  @if ($isIntraState)
                    <tr>
                      <th>CGST</th>
                      <td class="text-end">{{ number_format((float) $invoice->tax_total / 2, 0) }}</td>
                    </tr>
                    <tr>
                      <th>SGST</th>
                      <td class="text-end">{{ number_format((float) $invoice->tax_total / 2, 0) }}</td>
                    </tr>
                  @else
                    <tr>
                      <th>IGST</th>
                      <td class="text-end">{{ number_format((float) $invoice->tax_total, 0) }}</td>
                    </tr>
                  @endif

                  <tr>
                    <th>Courier Charge</th>
                    <td class="text-end">{{ number_format((float) ($invoice->courier_charge ?? 0), 2) }}</td>
                  </tr>
                  <tr>
                    <th>Round Off</th>
                    <td class="text-end">{{ number_format((float) $invoice->round_off, 0) }}</td>
                  </tr>
                  <tr>
                    <th>Grand Total</th>
                    <td class="text-end fw-semibold">{{ number_format((float) $invoice->grand_total, 0) }}</td>
                  </tr>
                  <tr>
                    <th>Paid</th>
                    <td class="text-end text-success">{{ number_format((float) $invoice->paid_amount, 0) }}</td>
                  </tr>
                  <tr>
                    <th>Pending</th>
                    <td class="text-end text-danger">{{ number_format((float) $invoice->pending_amount, 0) }}</td>
                  </tr>
                </table>
              </div>
            </div>
          @endif
        </div>
      </div>

      <div class="row g-6">
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Notes</h5>
            </div>
            <div class="card-body">
              {!! nl2br(e($invoice->notes ?: '-')) !!}
            </div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Terms & Payment Details</h5>
            </div>
            <div class="card-body">
              <div class="mb-3">
                <strong>Terms:</strong><br>
                {!! nl2br(e($invoice->terms ?: '-')) !!}
              </div>

              <div class="mb-2"><strong>Bank Name:</strong> {{ $invoice->bank_name ?: '-' }}</div>
              <div class="mb-2"><strong>A/c Name:</strong> {{ $invoice->bank_account_name ?: '-' }}</div>
              <div class="mb-2"><strong>A/c Number:</strong> {{ $invoice->bank_account_no ?: '-' }}</div>
              <div class="mb-2"><strong>IFSC Code:</strong> {{ $invoice->bank_ifsc ?: '-' }}</div>
              <div><strong>UPI ID:</strong> {{ $invoice->upi_id ?: '-' }}</div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
@endsection
