@extends('layouts/contentNavbarLayout')

@section('title', 'Voucher Details')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('content')
  @php
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => $currencySymbol . ' ' . number_format((float) $value, 2);
    $voucherRouteParams = array_merge($routeParams, ['voucher' => $voucher->id]);
    $badgeClass = match ($voucher->type) {
        'asset' => 'info',
        'liability' => 'warning',
        'income' => 'success',
        'expense' => 'danger',
        'equity' => 'primary',
        default => 'secondary',
    };
  @endphp

  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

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
              @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.print'))
                <a href="{{ route($rolePrefix . '.vouchers.print', $voucherRouteParams) }}" class="btn btn-label-dark"
                  target="_blank">
                  Print
                </a>
              @endif
              @if ($canManageVouchers && !$voucher->is_system_generated && \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.edit'))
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
                    <span class="badge bg-{{ $badgeClass }}">
                      {{ ucfirst($voucher->type) }}
                    </span>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Voucher Category</div>
                  <div class="fw-semibold">{{ $voucher->category_label }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Entry Source</div>
                  <div class="fw-semibold">{{ $voucher->is_system_generated ? 'Auto Generated' : 'Manual Voucher' }}</div>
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
                <div class="col-md-4">
                  <div class="text-muted small">Counterparty Ledger</div>
                  <div class="fw-semibold">{{ optional($voucher->counterpartyLedger)->name ?: '-' }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Secondary Ledger</div>
                  <div class="fw-semibold">{{ optional($voucher->secondaryLedger)->name ?: '-' }}</div>
                </div>
                <div class="col-md-6">
                  <div class="text-muted small">Party / Vendor Name</div>
                  <div class="fw-semibold">{{ $voucher->display_party_name }}</div>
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
                <div class="col-md-4">
                  <div class="text-muted small">TDS %</div>
                  <div class="fw-semibold">{{ number_format((float) $voucher->effective_tds_percent, 2) }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">TDS Amount</div>
                  <div class="fw-semibold">{{ $money($voucher->effective_tds_amount) }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Net After TDS</div>
                  <div class="fw-semibold">{{ $money($voucher->net_amount_after_tds) }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Principal Amount</div>
                  <div class="fw-semibold">{{ $money($voucher->principal_amount ?? 0) }}</div>
                </div>
                <div class="col-md-4">
                  <div class="text-muted small">Interest Amount</div>
                  <div class="fw-semibold">{{ $money($voucher->interest_amount ?? 0) }}</div>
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
                      <a href="{{ \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.attachment') ? route($rolePrefix . '.vouchers.attachment', $voucherRouteParams) : asset('storage/' . $voucher->attachment_path) }}" target="_blank">Open Attachment</a>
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

                @if ($canManageVouchers && !$voucher->is_system_generated && \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.destroy'))
                  <form action="{{ route($rolePrefix . '.vouchers.destroy', $voucherRouteParams) }}" method="POST"
                    class="confirm-delete-voucher">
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

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Journal Lines</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered align-middle mb-0">
            <thead>
              <tr>
                <th>Account</th>
                <th>Narration</th>
                <th class="text-end">Debit</th>
                <th class="text-end">Credit</th>
              </tr>
            </thead>
            <tbody>
              @forelse (($accountingTransaction?->lines ?? collect()) as $line)
                <tr>
                  <td>{{ $line->account?->name ?: '-' }}</td>
                  <td>{{ $line->narration ?: '-' }}</td>
                  <td class="text-end">{{ number_format((float) $line->debit, 2) }}</td>
                  <td class="text-end">{{ number_format((float) $line->credit, 2) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center text-muted">No journal lines found for this voucher.</td>
                </tr>
              @endforelse
            </tbody>
            @if ($accountingTransaction)
              <tfoot>
                <tr>
                  <th colspan="2" class="text-end">Totals</th>
                  <th class="text-end">{{ number_format((float) $accountingTransaction->total_debit, 2) }}</th>
                  <th class="text-end">{{ number_format((float) $accountingTransaction->total_credit, 2) }}</th>
                </tr>
              </tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      document.querySelectorAll('.confirm-delete-voucher').forEach(form => {
        form.addEventListener('submit', function(event) {
          if (typeof Swal === 'undefined') {
            if (!window.confirm('Delete this voucher?')) {
              event.preventDefault();
            }
            return;
          }

          event.preventDefault();

          Swal.fire({
            title: 'Delete voucher?',
            text: 'This will remove the voucher and its journal lines.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
              confirmButton: 'btn btn-danger me-2',
              cancelButton: 'btn btn-label-secondary'
            },
            buttonsStyling: false
          }).then(result => {
            if (result.isConfirmed) {
              HTMLFormElement.prototype.submit.call(form);
            }
          });
        });
      });
    });
  </script>
@endsection
