@extends('layouts/layoutMaster')
@section('title', 'Create Inventory Item')
@section('content')
<form method="POST" action="{{ route((auth()->user()->hasRole('Store Manager') ? 'store-manager' : 'admin') . '.inventory.items.store') }}" enctype="multipart/form-data">
  @csrf
  @php($branchStocksById = collect())
  @include('admin.inventory._form')
</form>
@endsection
