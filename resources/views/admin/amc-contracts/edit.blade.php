@extends('layouts.layoutMaster')
@section('title','Edit AMC Subscription')
@section('content')
  <div class="card border-0 shadow-sm">
    <div class="card-header border-bottom">
      <h4 class="mb-1">Edit {{ $amcContract->contract_no }}</h4>
    </div>
    <form method="POST" action="{{ route('amc-contracts.update', $amcContract) }}">
      @csrf
      @method('PUT')
      <div class="card-body">
        @include('components.app-alerts')
        @include('admin.amc-contracts._form')
      </div>
      <div class="card-footer text-end">
        <a class="btn btn-label-secondary" href="{{ route('amc-contracts.index') }}">Cancel</a>
        <button class="btn btn-primary">Update Subscription</button>
      </div>
    </form>
  </div>
@endsection

@section('page-script')
  @include('admin.amc-contracts._lookup-script')
@endsection
