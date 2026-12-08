@extends('layouts.layoutMaster')
@section('title', 'Edit Terms & Conditions')
@section('content')
<div class="card border-0 shadow-sm">
  <div class="card-header border-bottom"><h4 class="mb-1">Edit Terms & Conditions</h4><p class="text-muted mb-0">Changes affect future selections only.</p></div>
  <form method="POST" action="{{ route('admin.term-conditions.update', $termCondition) }}">
    @csrf @method('PUT')
    <div class="card-body">@include('components.app-alerts') @include('admin.term-conditions._form')</div>
    <div class="card-footer text-end"><a href="{{ route('admin.term-conditions.index') }}" class="btn btn-label-secondary">Cancel</a> <button class="btn btn-primary">Update Term</button></div>
  </form>
</div>
@endsection
