@extends('layouts/layoutMaster')

@section('title', 'Add Customer')

@section('content')
  @php
    $rolePrefix = 'admin';

    if (auth()->user()->hasRole('Billing')) {
        $rolePrefix = 'billing';
    } elseif (auth()->user()->hasRole('Sales')) {
        $rolePrefix = 'sales';
    } elseif (auth()->user()->hasRole('Store Manager')) {
        $rolePrefix = 'store-manager';
    } elseif (auth()->user()->hasRole('CRM')) {
        $rolePrefix = 'crm';
    }

    $branchParam = request()->route('branch') ? ['branch' => request()->route('branch')] : [];
  @endphp

  <form method="POST" action="{{ route($rolePrefix . '.customers.store', $branchParam) }}">
    @csrf
    @include('admin.customers._form', ['customer' => new \App\Models\Customer(['status' => true])])
  </form>
@endsection
