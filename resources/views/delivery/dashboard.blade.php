@extends('layouts.app')

@section('title', 'Delivery Dashboard')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4">
      <h4 class="mb-1">Delivery Dashboard</h4>
      <p class="text-muted mb-0">Invoice and delivery-related document overview.</p>
    </div>

    @include('components.dashboard.common')
  </div>
@endsection
