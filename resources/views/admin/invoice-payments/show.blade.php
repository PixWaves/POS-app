@extends('layouts/layoutMaster')

@section('title', 'Payment Entry')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <h4 class="mb-1">{{ $payment->invoice?->document_no ?: 'Payment Entry' }}</h4>
          <p class="text-muted mb-0">Collection entry details</p>
        </div>

        <div class="d-flex gap-2">
          <a href="{{ route($rolePrefix . '.invoice-payments.index', $routeParams) }}" class="btn btn-label-secondary">Back</a>
          @if ($canManagePayments)
            <a href="{{ route($rolePrefix . '.invoice-payments.edit', $routeParams + ['invoice_payment' => $payment->id]) }}"
              class="btn btn-primary">Edit</a>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <div class="mb-2"><strong>Customer / Dealer:</strong> {{ $payment->dealer?->business_name ?: ($payment->invoice?->customer_name ?: '-') }}</div>
          <div class="mb-2"><strong>Invoice:</strong> {{ $payment->invoice?->document_no ?: '-' }}</div>
          <div class="mb-2"><strong>Payment Date:</strong> {{ optional($payment->payment_date)->format('d-m-Y') }}</div>
          <div class="mb-2"><strong>Branch:</strong> {{ $payment->branch?->name ?: '-' }}</div>
          <div class="mb-2"><strong>Mode:</strong> {{ strtoupper($payment->payment_mode ?: '-') }}</div>
          <div class="mb-2"><strong>Amount:</strong> {{ number_format((float) $payment->amount, 2) }}</div>
          <div class="mb-2"><strong>Reference:</strong> {{ $payment->reference_number ?: '-' }}</div>
          <div><strong>Notes:</strong> {{ $payment->notes ?: '-' }}</div>
        </div>
      </div>
    </div>
  </div>
@endsection
