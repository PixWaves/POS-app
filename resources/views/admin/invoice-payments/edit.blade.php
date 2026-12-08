@extends('layouts/layoutMaster')

@section('title', 'Edit Payment Entry')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('content')
  <div class="row">
    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
          <h4 class="mb-1">Edit Payment Entry</h4>
          <p class="text-muted mb-0">Update collected amount, mode, or invoice mapping.</p>
        </div>
      </div>

      <form method="POST"
        action="{{ route($rolePrefix . '.invoice-payments.update', $routeParams + ['invoice_payment' => $payment->id]) }}"
        id="payment-entry-form">
        @csrf
        @method('PUT')
        @php($submitLabel = 'Update Payment Entry')
        @include('admin.invoice-payments._form')
      </form>
    </div>
  </div>
@endsection

@section('page-script')
  @include('admin.invoice-payments.partials.form-script')
@endsection
