@extends('layouts/layoutMaster')

@section('title', 'Create Category')

@section('content')
  <div class="row">
    <div class="col-lg-6">
      @include('components.app-alerts')
      <div class="card">
        <div class="card-header">
          <h4 class="mb-1">Create Category</h4>
          <p class="text-muted mb-0">Use this for category-wise stock tracking and reporting.</p>
        </div>
        <div class="card-body">
          <form method="POST" action="{{ route($rolePrefix . '.inventory.categories.store', $routeParams) }}">
            @csrf
            @include('admin.inventory.categories._form')
            <div class="d-flex justify-content-end gap-2">
              <a href="{{ route($rolePrefix . '.inventory.categories.index', $routeParams) }}"
                class="btn btn-label-secondary">Cancel</a>
              <button type="submit" class="btn btn-primary">Save Category</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
