@extends('layouts.layoutMaster')

@section('title', 'Directors Dashboard')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4">
      <h4 class="mb-1">Directors Dashboard</h4>
      <p class="text-muted mb-0">Management overview across sales, collections, stock and performance.</p>
    </div>

    @include('components.dashboard.common')
  </div>
@endsection
