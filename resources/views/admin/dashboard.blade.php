@extends('layouts.layoutmaster')

@section('title', 'Admin Dashboard')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="mb-1">Admin Dashboard</h4>
        <p class="text-muted mb-0">Business overview, sales, stock and invoice summary.</p>
      </div>
    </div>

    @include('components.dashboard.common')
  </div>
@endsection
