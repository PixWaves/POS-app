@extends('layouts/layoutMaster')
@php
  $rolePrefix = 'admin';

  if (auth()->user()->hasRole('Directors')) {
      $rolePrefix = 'directors';
  } elseif (auth()->user()->hasRole('Accounts')) {
      $rolePrefix = 'accounts';
  } elseif (auth()->user()->hasRole('Store Manager')) {
      $rolePrefix = 'store-manager';
  } elseif (auth()->user()->hasRole('Billing')) {
      $rolePrefix = 'billing';
  } elseif (auth()->user()->hasRole('Sales')) {
      $rolePrefix = 'sales';
  } elseif (auth()->user()->hasRole('CRM')) {
      $rolePrefix = 'crm';
  } elseif (auth()->user()->hasRole('Delivery')) {
      $rolePrefix = 'delivery';
  }

  $branchParam = request()->route('branch') ? ['branch' => request()->route('branch')] : [];

  $canManageInventory = in_array($rolePrefix, ['admin', 'store-manager'], true);
@endphp
@section('title', 'Edit Inventory Item')

@section('content')
  <form method="POST"
    action="{{ route($rolePrefix . '.inventory.items.update', array_merge($branchParam, ['item' => $item->id])) }}"
    enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('admin.inventory._form')
  </form>
@endsection
