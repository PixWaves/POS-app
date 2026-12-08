@extends('layouts.layoutmaster')

@section('title', 'Accounts Dashboard')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4">
      <h4 class="mb-1">Accounts Dashboard</h4>
      <p class="text-muted mb-0">Collections, pending amount, payment summary and financial status.</p>
    </div>

    @include('components.dashboard.common')
  </div>
@endsection
