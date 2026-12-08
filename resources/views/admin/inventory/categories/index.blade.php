@extends('layouts/layoutMaster')

@section('title', 'Inventory Categories')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1">Inventory Categories</h4>
          <p class="text-muted mb-0">Create and manage product categories like Commercial Items, Spare Parts, Domestic, and International.</p>
        </div>

        @if ($canManageCategories)
          <a href="{{ route($rolePrefix . '.inventory.categories.create', $routeParams) }}" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i> Add Category
          </a>
        @endif
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Name</th>
                <th>Code</th>
                <th>Products</th>
                <th>Enabled prices</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($categories as $category)
                <tr>
                  <td class="fw-semibold">{{ $category->name }}</td>
                  <td>{{ $category->code }}</td>
                  <td>{{ $category->products_count }}</td>
                  <td>
                    <div class="d-flex flex-wrap gap-1">
                      @forelse ($category->enabledPriceFields() as $label)
                        <span class="badge bg-label-info">{{ $label }}</span>
                      @empty
                        <span class="text-muted">None</span>
                      @endforelse
                    </div>
                  </td>
                  <td>
                    <span class="badge bg-label-{{ $category->status ? 'success' : 'danger' }}">
                      {{ $category->status ? 'Active' : 'Inactive' }}
                    </span>
                  </td>
                  <td class="text-end">
                    @if ($canManageCategories)
                      <div class="d-inline-flex gap-1">
                        <a href="{{ route($rolePrefix . '.inventory.categories.edit', $routeParams + ['category' => $category->id]) }}"
                          class="btn btn-sm btn-primary">Edit</a>
                        <form method="POST"
                          action="{{ route($rolePrefix . '.inventory.categories.destroy', $routeParams + ['category' => $category->id]) }}"
                          onsubmit="return confirm('Delete this category?')">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-label-danger">Delete</button>
                        </form>
                      </div>
                    @else
                      <span class="text-muted">View only</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center py-5 text-muted">No categories found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-body border-top">
          {{ $categories->links() }}
        </div>
      </div>
    </div>
  </div>
@endsection
