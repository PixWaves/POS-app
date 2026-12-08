@extends('layouts.layoutMaster')
@section('title','New AMC Subscription')
@section('content')
  <div class="card border-0 shadow-sm">
    <div class="card-header border-bottom">
      <h4 class="mb-1">New AMC Subscription</h4>
      <p class="text-muted mb-0">Track coverage, serial number, expiry and renewal reminders.</p>
    </div>
    <form method="POST" action="{{ route('amc-contracts.store') }}">
      @csrf
      <div class="card-body">
        @include('components.app-alerts')
        @include('admin.amc-contracts._form')
      </div>
      <div class="card-footer text-end">
        <a class="btn btn-label-secondary" href="{{ route('amc-contracts.index') }}">Cancel</a>
        <button class="btn btn-primary">Create Subscription</button>
      </div>
    </form>
  </div>
@endsection

@section('page-script')
  @include('admin.amc-contracts._lookup-script')
@endsection
