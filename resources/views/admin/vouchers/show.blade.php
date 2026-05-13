@extends('layouts/contentNavbarLayout')

@section('title', 'Voucher Details')

@section('content')
  @php
    $money = fn ($value) => 'Rs. ' . number_format((float) $value, 2);
    $voucherRouteParams = array_merge($routeParams, ['voucher' => $voucher->id]);
  @endphp

  <div class="row g-4">
    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
            <div>
              <h4 class="card-title mb-1">Voucher {{ $voucher->voucher_no }}</h4>
              <p class="text-muted mb-0">{{ ucfirst($voucher->type) }} voucher details and payment information.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.pdf'))
                <a href="{{ route($rolePrefix . '.vouchers.pdf', $voucherRouteParams) }}" class="btn btn-outline-secondary">
                  PDF
                </a>
              @endif
              @if ($canManageVouchers && \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.edit'))
                <a href="{{ route($rolePrefix . '.vouchers.edit', $voucherRouteParams) }}" class="btn btn-primary">
                  Edit
                </a>
              @endif
              <a href="{{ route($rolePrefix . '.vouchers.index', $routeParams) }}" class="btn btn-label-secondary">
                Back
              </a>
            </div>
          </div>
        </div>

        <div class="card-body">
          <div class="row g-4">
            <div class="col-lg-8">
              <div class="row g-3">
                <div class="col-md-4">
                  <div class="text-muted small">Voucher Number</div>
                  <div class="fw-semibold">{{ $voucher->voucher_no }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Voucher Date</div>
                  <div class="fw-semibold">{{ optional($voucher->voucher_date)->format('d-m-Y') ?: '-' }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Voucher Type</div>
                  <div>
                    <span class="badge bg-{{ $voucher->type === 'income' ? 'success' : 'danger' }}">
                      {{ ucfirst($voucher->type) }}
                    </span>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Branch</div>
                  <div class="fw-semibold">{{ optional($voucher->branch)->name ?: 'Unassigned' }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Ledger</div>
                  <div class="fw-semibold">{{ optional($voucher->ledger)->name ?: '-' }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Payment Mode</div>
                  <div class="fw-semibold">{{ strtoupper($voucher->payment_mode ?: '-') }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Payment Account</div>
                  <div class="fw-semibold">{{ optional($voucher->paymentAccount)->name ?: '-' }}</div>
                </div>
                <div class="col-md-6">
                  <div class="text-muted small">Party Name</div>
                  <div class="fw-semibold">{{ $voucher->party_name ?: '-' }}</div>
                </div>
                <div class="col-md-6">
                  <div class="text-muted small">Receiver GSTIN</div>
                  <div class="fw-semibold">{{ $voucher->receiver_gstin ?: '-' }}</div>
                </div>
                <div class="col-md-6">
                  <div class="text-muted small">Reference Number</div>
                  <div class="fw-semibold">{{ $voucher->reference_number ?: '-' }}</div>
                </div>
                <div class="col-md-6">
                  <div class="text-muted small">Created By</div>
                  <div class="fw-semibold">{{ optional($voucher->creator)->name ?: '-' }}</div>
                </div>
                <div class="col-md-6">
                  <div class="text-muted small">Business</div>
                  <div class="fw-semibold">{{ optional($voucher->business)->name ?: '-' }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Taxable Amount</div>
                  <div class="fw-semibold">{{ $money($voucher->effective_taxable_amount) }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">GST %</div>
                  <div class="fw-semibold">{{ number_format((float) $voucher->effective_gst_percent, 2) }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">GST Amount</div>
                  <div class="fw-semibold">{{ $money($voucher->effective_gst_amount) }}</div>
                </div>
                <div class="col-12">
                  <div class="text-muted small">Narration</div>
                  <div class="border rounded p-3 bg-label-secondary">
                    {{ $voucher->narration ?: 'No narration added.' }}
                  </div>
                </div>
                <div class="col-12">
                  <div class="text-muted small">Attachment</div>
                  <div class="fw-semibold">
                    @if ($voucher->attachment_path)
                      <a href="{{ asset('storage/' . $voucher->attachment_path) }}" target="_blank">Open Attachment</a>
                    @else
                      -
                    @endif
                  </div>
                </div>
              </div>
            </div>

            <div class="col-lg-4">
              <div class="border rounded p-4 h-100 bg-label-secondary">
                <div class="text-muted small mb-2">Amount</div>
                <h2 class="mb-3">{{ $money($voucher->amount) }}</h2>
                <div class="text-muted small mb-2">Amount in Words</div>
                <div class="fw-semibold mb-4">{{ $voucher->amount_in_words ?: '-' }}</div>

                @if ($canManageVouchers && \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.destroy'))
                  <form action="{{ route($rolePrefix . '.vouchers.destroy', $voucherRouteParams) }}" method="POST"
                    onsubmit="return confirm('Delete this voucher?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger w-100">Delete Voucher</button>
                  </form>
                @endif
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
