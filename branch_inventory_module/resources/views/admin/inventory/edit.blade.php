@extends('layouts/layoutMaster')
@section('title', 'Edit Inventory Item')
@section('content')
<form method="POST" action="{{ route((auth()->user()->hasRole('Store Manager') ? 'store-manager' : 'admin') . '.inventory.items.update', $item) }}" enctype="multipart/form-data">
  @csrf
  @method('PUT')
  @include('admin.inventory._form')
</form>
@endsection
