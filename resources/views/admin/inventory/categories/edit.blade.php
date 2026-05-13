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
            <div class="mb-3">
              <label class="form-label">Category Name</label>
              <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                value="{{ old('name', $category->name) }}" required>
              @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>
            <div class="mb-3">
              <label class="form-label">Code</label>
              <input type="text" name="code" class="form-control @error('code') is-invalid @enderror"
                value="{{ old('code', $category->code) }}" required>
              @error('code')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>
            <div class="form-check form-switch mb-4">
              <input class="form-check-input" type="checkbox" name="status" value="1" id="category_status"
                @checked(old('status', $category->status))>
              <label class="form-check-label" for="category_status">Active Category</label>
            </div>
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
