@extends('layouts/layoutMaster')

@section('title', 'Edit Delivery Challan')

@section('content')
  <form method="POST" action="{{ route('delivery-challans.update', $challan) }}">
    @csrf
    @method('PUT')
    @include('admin.delivery-challans._form')
  </form>
@endsection
