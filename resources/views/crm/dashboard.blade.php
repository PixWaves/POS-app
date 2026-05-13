@extends('layouts.app')

@section('title', 'CRM Dashboard')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4">
      <h4 class="mb-1">CRM Dashboard</h4>
      <p class="text-muted mb-0">Customer follow-up, quotation and proforma overview.</p>
    </div>

    @include('components.dashboard.common')
  </div>
@endsection
