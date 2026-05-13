@extends('layouts.layoutmaster')
@section('title', 'Store Manager Dashboard')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4">
      <h4 class="mb-1">Store Manager Dashboard</h4>
      <p class="text-muted mb-0">Branch stock, product movement and billing activity overview.</p>
    </div>

    @include('components.dashboard.common')
  </div>
@endsection
