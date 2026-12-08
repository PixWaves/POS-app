@extends('layouts/layoutMaster')

@section('title', 'Quotation Details')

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
    } elseif (auth()->user()->hasRole('CRM')) {
        $rolePrefix = 'crm';
    } else {
        $rolePrefix = 'admin';
    }

    $totalQty = collect($quotation->items)->sum(fn($item) => (float) ($item->qty ?? 0));
    $money = fn ($value) => \App\Support\MoneyFormat::display($value);
    $isDomesticDocument = $quotation->items->isNotEmpty() && $quotation->items->every(
        fn ($item) => strtolower((string) ($item->product_type ?: ($item->product?->invoice_group ?: 'professional'))) === 'domestic'
    );
    $routeBranch = request()->route('branch');
    $routeParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];
    $quotationRouteParams = array_merge($routeParams, ['quotation' => $quotation->id]);
  @endphp

  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card mb-4">
        <div
          class="card-header border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
          <div>
            <h4 class="mb-1">{{ $quotation->quotation_no }}</h4>
            <p class="mb-0 text-body-secondary">Quotation details</p>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route($rolePrefix . '.quotations.index', $routeParams) }}" class="btn btn-label-secondary">
              <i class="icon-base ti tabler-arrow-left me-1"></i> Back
            </a>

            @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.quotations.edit'))
              <a href="{{ route($rolePrefix . '.quotations.edit', $quotationRouteParams) }}" class="btn btn-label-primary">
                <i class="icon-base ti tabler-edit me-1"></i> Edit
              </a>
            @endif

            <a href="{{ route($rolePrefix . '.quotations.print', $quotationRouteParams) }}" target="_blank"
              class="btn btn-label-dark">
              <i class="icon-base ti tabler-printer me-1"></i> Print
            </a>

            <a href="{{ route($rolePrefix . '.quotations.pdf', $quotationRouteParams) }}" class="btn btn-label-danger">
              <i class="icon-base ti tabler-file-type-pdf me-1"></i> PDF
            </a>

            @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.quotations.email'))
              <form action="{{ route($rolePrefix . '.quotations.email', $quotationRouteParams) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success">
                  <i class="icon-base ti tabler-mail me-1"></i> Send Mail
                </button>
              </form>
            @endif
          </div>
        </div>

        <div class="card-body">
          <div class="row g-4">
            <div class="col-md-4">
              <div class="border rounded p-3 h-100">
                <h6 class="mb-3">Quotation Info</h6>

                <div class="mb-2 d-flex justify-content-between gap-3">
                  <span class="text-body-secondary">Quotation No</span>
                  <span class="fw-semibold text-end">{{ $quotation->quotation_no ?: '-' }}</span>
                </div>

                <div class="mb-2 d-flex justify-content-between gap-3">
                  <span class="text-body-secondary">Date</span>
                  <span class="fw-semibold text-end">
                    {{ $quotation->quotation_date ? \Carbon\Carbon::parse($quotation->quotation_date)->format('d/m/Y') : '-' }}
                  </span>
                </div>

                <div class="mb-2 d-flex justify-content-between gap-3">
                  <span class="text-body-secondary">Expiry Date</span>
                  <span class="fw-semibold text-end">
                    {{ $quotation->expiry_date ? \Carbon\Carbon::parse($quotation->expiry_date)->format('d/m/Y') : '-' }}
                  </span>
                </div>

                <div class="mb-2 d-flex justify-content-between gap-3">
                  <span class="text-body-secondary">Status</span>
                  <span class="text-end">
                    @php
                      $status = strtolower($quotation->status ?? 'draft');
                      $statusClass = match ($status) {
                          'sent' => 'bg-label-info',
                          'accepted' => 'bg-label-success',
                          'rejected' => 'bg-label-danger',
                          'expired' => 'bg-label-warning',
                          default => 'bg-label-secondary',
                      };
                    @endphp
                    <span class="badge {{ $statusClass }}">{{ ucfirst($quotation->status ?? 'draft') }}</span>
                  </span>
                </div>

                <div class="mb-2 d-flex justify-content-between gap-3">
                  <span class="text-body-secondary">Place Of Supply</span>
                  <span class="fw-semibold text-end">{{ $quotation->place_of_supply ?: '-' }}</span>
                </div>
                <div class="mb-2 d-flex justify-content-between gap-3">
                  <span class="text-body-secondary">Format</span>
                  <span class="fw-semibold text-end">{{ ucfirst($quotation->invoice_format ?: 'professional') }}</span>
                </div>
                <div class="mb-2 d-flex justify-content-between gap-3">
                  <span class="text-body-secondary">Payment Mode</span>
                  <span class="fw-semibold text-end">{{ $quotation->payment_mode ?: '-' }}</span>
                </div>
                @if (strtoupper((string) $quotation->payment_mode) === 'CREDIT')
                  <div class="mb-2 d-flex justify-content-between gap-3">
                    <span class="text-body-secondary">Credit Period</span>
                    <span class="fw-semibold text-end">{{ (int) $quotation->credit_period_days }} days</span>
                  </div>
                @endif
                <div class="mb-2 d-flex justify-content-between gap-3">
                  <span class="text-body-secondary">Warranty Letter</span>
                  <span class="fw-semibold text-end">{{ $quotation->attach_warranty_letter ? 'Attached to output' : 'Not attached' }}</span>
                </div>

                <div class="d-flex justify-content-between gap-3">
                  <span class="text-body-secondary">Sales Person</span>
                  <span class="fw-semibold text-end">{{ $quotation->sales_person ?: '-' }}</span>
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="border rounded p-3 h-100">
                <h6 class="mb-3">Customer Info</h6>

                <div class="mb-2">
                  <span class="text-body-secondary d-block">Customer Name</span>
                  <span class="fw-semibold">{{ $quotation->customer_name ?: 'N/A' }}</span>
                </div>

                <div class="mb-2">
                  <span class="text-body-secondary d-block">Email</span>
                  <span>{{ $quotation->customer_email ?: 'N/A' }}</span>
                </div>

                <div class="mb-2">
                  <span class="text-body-secondary d-block">Phone</span>
                  <span>{{ $quotation->customer_phone ?: 'N/A' }}</span>
                </div>

                <div class="mb-2">
                  <span class="text-body-secondary d-block">GSTIN</span>
                  <span>{{ $quotation->customer_gstin ?: 'N/A' }}</span>
                </div>

                <div class="mb-0">
                  <span class="text-body-secondary d-block">PAN</span>
                  <span>{{ $quotation->customer_pan ?: 'N/A' }}</span>
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="border rounded p-3 h-100">
                <h6 class="mb-3">Address Info</h6>

                <div class="mb-3">
                  <span class="text-body-secondary d-block mb-1">Billing Address</span>
                  <div>{!! nl2br(e($quotation->billing_address ?: 'N/A')) !!}</div>
                </div>

                <div class="mb-0">
                  <span class="text-body-secondary d-block mb-1">Shipping Address</span>
                  <div>{!! nl2br(e($quotation->shipping_address ?: ($quotation->billing_address ?: 'N/A'))) !!}</div>
                  @if (!empty($quotation->shipping_name))
                    <small class="text-body-secondary d-block mt-1">Ship To: {{ $quotation->shipping_name }}</small>
                  @endif
                </div>
              </div>
            </div>
          </div>

          <div class="mt-4">
            <div class="table-responsive">
              <table class="table table-bordered align-middle">
                <thead class="table-light">
                  <tr>
                    <th style="width: 60px;">#</th>
                    <th>Item</th>
                    <th style="width: 130px;">Model No</th>
                    <th style="width: 120px;">HSN/SAC</th>
                    <th style="width: 100px;" class="text-end">Qty</th>
                    <th style="width: 130px;">Product Type</th>
                    <th style="width: 130px;">Price Type</th>
                    @if ($isDomesticDocument)<th style="width: 110px;" class="text-end">MRP</th>@endif
                    <th style="width: 110px;" class="text-end">Unit Price</th>
                    @if ($isDomesticDocument)<th style="width: 110px;" class="text-end">Discount</th>@endif
                    <th style="width: 120px;" class="text-end">Taxable</th>
                    <th style="width: 100px;" class="text-end">Tax %</th>
                    <th style="width: 140px;" class="text-end">Line Total</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($quotation->items as $index => $item)
                    @php
                      $product = $item->product ?? null;

                      $itemName = $item->item_name ?: $product->name ?? '-';
                      $description =
                          $item->description ?: $product->sales_description ?? ($product->description ?? null);
                      $modelNumber = $item->model_number ?: $product->model_no ?? '-';
                      $hsnCode = $item->hsn_code ?: $product->hsn_sac_code ?? '-';

                      $qty = (float) ($item->qty ?? 0);

                      $rateRaw = $item->rate;
                      if ($rateRaw === null || $rateRaw === '' || (float) $rateRaw == 0) {
                          $rateRaw = $item->unit_price;
                      }
                      if ($rateRaw === null || $rateRaw === '' || (float) $rateRaw == 0) {
                          $rateRaw = $product->sales_price ?? ($product->price ?? 0);
                      }
                      $rate = (float) $rateRaw;

                      $discountAmount = (float) ($item->discount_amount ?? 0);

                      $taxPercent = $item->tax_percent;
                      if ($taxPercent === null || $taxPercent === '') {
                          $taxPercent = $product->tax_percent ?? ($product->tax ?? 0);
                      }
                      $taxPercent = (float) $taxPercent;

                      $productType = strtolower((string) ($item->product_type ?: ($product?->invoice_group ?: 'professional')));
                      $lineTotal = $item->line_total;
                      if ($lineTotal === null || $lineTotal === '') {
                          $netAmount = max(0, $qty * $rate - $discountAmount);
                          $lineTotal = $productType === 'domestic'
                              ? $netAmount
                              : $netAmount + ($netAmount * $taxPercent / 100);
                      }
                      $lineTotal = (float) $lineTotal;

                      $unitName = $item->unit_name ?: optional($product->unit)->name ?? null;
                    @endphp

                    <tr>
                      <td>{{ $index + 1 }}</td>
                      <td>
                        <div class="fw-semibold">{{ $itemName }}</div>
                        @if (!empty($description))
                          <small class="text-body-secondary">{{ $description }}</small>
                        @endif
                      </td>
                      <td>{{ $modelNumber }}</td>
                      <td>{{ $hsnCode }}</td>
                      <td class="text-end">
                        {{ number_format($qty, 3) }}
                        @if ($unitName)
                          <small class="text-body-secondary d-block">{{ $unitName }}</small>
                        @endif
                      </td>
                      <td>{{ ucfirst($item->product_type ?: 'professional') }}</td>
                      <td>{{ \App\Services\ProductPriceService::TYPES[$item->price_type ?? ''] ?? ($item->price_type ?: '-') }}</td>
                      @if ($isDomesticDocument)<td class="text-end">{{ $money($item->mrp_snapshot ?: ($product?->mrp ?? 0)) }}</td>@endif
                      <td class="text-end">{{ $money($rate) }}</td>
                      @if ($isDomesticDocument)<td class="text-end">{{ $money($discountAmount) }}</td>@endif
                      <td class="text-end">{{ $money($item->taxable_value ?? 0) }}</td>
                      <td class="text-end">{{ $money($taxPercent) }}</td>
                      <td class="text-end fw-semibold">{{ $money($lineTotal) }}</td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="{{ $isDomesticDocument ? 13 : 11 }}" class="text-center text-body-secondary py-4">No items found.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

          <div class="row justify-content-end mt-4">
            <div class="col-lg-5 col-md-6">
              <div class="border rounded p-3">
                <h6 class="mb-3">Amount Summary</h6>

                <div class="d-flex justify-content-between mb-2">
                  <span class="text-body-secondary">Subtotal</span>
                  <span class="fw-medium">{{ number_format((float) ($quotation->subtotal ?? 0), 2) }}</span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                  <span class="text-body-secondary">Discount</span>
                  <span class="fw-medium">{{ number_format((float) ($quotation->discount_total ?? 0), 2) }}</span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                  <span class="text-body-secondary">Tax</span>
                  <span class="fw-medium">{{ number_format((float) ($quotation->tax_total ?? 0), 2) }}</span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                  <span class="text-body-secondary">Taxable</span>
                  <span class="fw-medium">{{ number_format($quotation->items->sum(fn ($item) => (float) ($item->taxable_value ?? 0)), 2) }}</span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                  <span class="text-body-secondary">Round Off</span>
                  <span class="fw-medium">{{ number_format((float) ($quotation->round_off ?? 0), 2) }}</span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                  <span class="text-body-secondary">Total Qty</span>
                  <span class="fw-medium">{{ number_format((float) $totalQty, 3) }}</span>
                </div>

                <hr class="my-2">

                <div class="d-flex justify-content-between">
                  <span class="fw-semibold">Grand Total</span>
                  <span class="fw-bold fs-5">{{ number_format((float) ($quotation->grand_total ?? 0), 2) }}</span>
                </div>
              </div>
            </div>
          </div>

          <div class="row g-4 mt-1">
            <div class="col-md-6">
              <div class="border rounded p-3 h-100">
                <h6 class="mb-3">Amount In Words</h6>
                <p class="mb-0">{{ $quotation->amount_in_words ?: '-' }}</p>
              </div>
            </div>

            <div class="col-md-6">
              <div class="border rounded p-3 h-100">
                <h6 class="mb-3">Bank / Payment Details</h6>
                <div class="mb-2"><strong>Bank Name:</strong> {{ $quotation->bank_name ?: '-' }}
                </div>
                <div class="mb-2"><strong>Account Name:</strong>
                  {{ $quotation->bank_account_name ?: '-' }}</div>
                <div class="mb-2"><strong>Account No:</strong> {{ $quotation->bank_account_no ?: '-' }}
                </div>
                <div class="mb-2"><strong>IFSC:</strong> {{ $quotation->bank_ifsc ?: '-' }}</div>
                <div class="mb-0"><strong>UPI ID:</strong> {{ $quotation->upi_id ?: 'N/A' }}</div>
              </div>
            </div>
          </div>

          @if (!empty($quotation->notes))
            <div class="mt-4">
              <div class="border rounded p-3">
                <h6 class="mb-2">Notes</h6>
                <p class="mb-0">{!! nl2br(e($quotation->notes)) !!}</p>
              </div>
            </div>
          @endif

          @if (!empty($quotation->terms))
            <div class="mt-4">
              <div class="border rounded p-3">
                <h6 class="mb-2">Terms & Conditions</h6>
                <p class="mb-0">{!! nl2br(e($quotation->terms)) !!}</p>
              </div>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
