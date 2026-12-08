@extends('layouts/layoutMaster')

@section('title', 'Edit Customer')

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

  <form method="POST"
    action="{{ route($rolePrefix . '.customers.update', array_merge($branchParam, ['customer' => $customer->id])) }}">
    @csrf
    @method('PUT')
    @include('admin.customers._form')
  </form>
@endsection
