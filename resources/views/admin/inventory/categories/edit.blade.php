@extends('layouts/layoutMaster')

@section('title', 'Edit Category')

@section('content')
  <div class="row">
    <div class="col-lg-6">
      @include('components.app-alerts')
      <div class="card">
        <div class="card-header">
          <h4 class="mb-1">Edit Category</h4>
          <p class="text-muted mb-0">Update category details used in inventory and reports.</p>
        </div>
        <div class="card-body">
          <form method="POST"
            action="{{ route($rolePrefix . '.inventory.categories.update', $routeParams + ['category' => $category->id]) }}">
            @csrf
            @method('PUT')
            @include('admin.inventory.categories._form')
            <div class="d-flex justify-content-end gap-2">
              <a href="{{ route($rolePrefix . '.inventory.categories.index', $routeParams) }}"
                class="btn btn-label-secondary">Cancel</a>
              <button type="submit" class="btn btn-primary">Update Category</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
