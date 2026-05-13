@extends('layouts.layoutMaster')

@section('title', 'Billing Dashboard')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4">
      <h4 class="mb-1">Billing Dashboard</h4>
      <p class="text-muted mb-0">Quotation, proforma, invoice and payment summary.</p>
    </div>

    @include('components.dashboard.common')
  </div>
@endsection
