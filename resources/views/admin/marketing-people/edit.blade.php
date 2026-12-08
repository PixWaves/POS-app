@extends('layouts/layoutMaster')

@section('title', 'Edit Marketing Person')

@section('content')
  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')
      <div class="card">
        <div class="card-header border-bottom">
          <h4 class="mb-1">Edit Marketing Person</h4>
          <p class="text-muted mb-0">{{ $marketingPerson->employee_id }} · {{ $marketingPerson->name }}</p>
        </div>
        <div class="card-body pt-5">
          <form method="POST" action="{{ route('admin.marketing-people.update', $marketingPerson) }}">
            @csrf
            @method('PUT')
            @include('admin.marketing-people._form')
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
