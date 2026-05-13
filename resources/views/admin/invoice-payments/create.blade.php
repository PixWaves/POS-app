@extends('layouts/layoutMaster')

@section('title', 'Payment Entry')

@section('content')
  <div class="row">
    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
          <h4 class="mb-1">Create Payment Entry</h4>
          <p class="text-muted mb-0">Record dealer collections against pending invoices.</p>
        </div>
      </div>

      <form method="POST" action="{{ route($rolePrefix . '.invoice-payments.store', $routeParams) }}" id="payment-entry-form">
        @csrf
        @php($submitLabel = 'Save Payment Entry')
        @include('admin.invoice-payments._form')
      </form>
    </div>
  </div>
@endsection

@section('page-script')
  @include('admin.invoice-payments.partials.form-script')
@endsection
