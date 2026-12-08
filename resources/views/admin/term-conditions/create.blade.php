@extends('layouts.layoutMaster')
@section('title', 'Add Terms & Conditions')
@section('content')
<div class="card border-0 shadow-sm">
  <div class="card-header border-bottom"><h4 class="mb-1">Add Terms & Conditions</h4><p class="text-muted mb-0">Create a reusable clause for invoices and proforma invoices.</p></div>
  <form method="POST" action="{{ route('admin.term-conditions.store') }}">
    @csrf
    <div class="card-body">@include('components.app-alerts') @include('admin.term-conditions._form')</div>
    <div class="card-footer text-end"><a href="{{ route('admin.term-conditions.index') }}" class="btn btn-label-secondary">Cancel</a> <button class="btn btn-primary">Save Term</button></div>
  </form>
</div>
@endsection
