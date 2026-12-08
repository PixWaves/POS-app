@extends('layouts/layoutMaster')

@section('title', 'Create ' . ($partyLabel ?? 'Dealer'))

@section('content')
  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')

      <div class="card">
        <div class="card-header">
          <h4 class="mb-1">Create {{ $partyLabel ?? 'Dealer' }}</h4>
          <p class="text-muted mb-0">{{ $partyLabel ?? 'Dealer' }} ID is auto-generated from company, location, and business name.</p>
        </div>
        <div class="card-body">
          <form method="POST" action="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.store', $routeParams) }}" enctype="multipart/form-data">
            @csrf
            @include('admin.dealers._form')
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
