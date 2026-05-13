@extends('layouts/layoutMaster')

@section('title', 'Auditor Dashboard')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4">
      <h4 class="mb-1">Auditor Dashboard</h4>
      <p class="text-muted mb-0">Audit-ready overview for collections, GST, vouchers, invoices, and branch-wise finance.
      </p>
    </div>

    @include('components.dashboard.common')
  </div>
@endsection
