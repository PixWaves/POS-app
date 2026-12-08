@extends('layouts/layoutMaster')

@section('title', 'Edit ' . ($partyLabel ?? 'Dealer'))

@section('content')
  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')

      <div class="card">
        <div class="card-header">
          <h4 class="mb-1">Edit {{ $partyLabel ?? 'Dealer' }}</h4>
          <p class="text-muted mb-0">{{ $partyLabel ?? 'Dealer' }} Code: <strong>{{ $dealer->dealer_code }}</strong></p>
        </div>
        <div class="card-body">
          <form method="POST" action="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.update', $routeParams + ['dealer' => $dealer->id]) }}"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('admin.dealers._form')
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
