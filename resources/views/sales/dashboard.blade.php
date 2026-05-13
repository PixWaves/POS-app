@extends('layouts.app')

@section('title', 'Sales Dashboard')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4">
      <h4 class="mb-1">Sales Dashboard</h4>
      <p class="text-muted mb-0">Sales performance, quotations, proforma and customer summary.</p>
    </div>

    @include('components.dashboard.common')
  </div>
@endsection
