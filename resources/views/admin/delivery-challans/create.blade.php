@extends('layouts/layoutMaster')

@section('title', 'Create Delivery Challan')

@section('content')
  <form method="POST" action="{{ route('delivery-challans.store') }}">
    @csrf
    @include('admin.delivery-challans._form')
  </form>
@endsection
