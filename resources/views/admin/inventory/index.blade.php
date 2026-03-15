@extends('layouts/layoutMaster')

@section('title', 'Inventory Items')

@section('content')
  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')

      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h4 class="mb-1">Inventory Items</h4>
            <p class="mb-0 text-body-secondary">Manage all inventory items.</p>
          </div>
          <a href="{{ route('inventory.items.create') }}" class="btn btn-primary">Add Item</a>
        </div>

        <div class="card-body pt-4">
          <div class="table-responsive">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Front</th>
                  <th>Name</th>
                  <th>Type</th>
                  <th>Category</th>
                  <th>Brand</th>
                  <th>Manufacturer</th>
                  <th>Unit</th>
                  <th>Selling Price</th>
                  <th>Track Inventory</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($items as $item)
                  <tr>
                    <td>
                      @if ($item->front_image)
                        <img src="{{ asset('storage/' . $item->front_image) }}"
                          style="height:50px;width:50px;object-fit:cover;" class="rounded">
                      @else
                        <span class="badge bg-label-secondary">No Image</span>
                      @endif
                    </td>
                    <td>{{ $item->name }}</td>
                    <td>{{ ucfirst($item->type) }}</td>
                    <td>{{ $item->category?->name }}</td>
                    <td>{{ $item->brand?->name }}</td>
                    <td>{{ $item->manufacturer?->name }}</td>
                    <td>{{ $item->unit?->name }}</td>
                    <td>{{ $item->sales_price }}</td>
                    <td>{{ $item->track_inventory ? 'Yes' : 'No' }}</td>
                    <td>{{ $item->status ? 'Active' : 'Inactive' }}</td>
                    <td>
                      <a href="{{ route('admin.inventory.items.edit', $item->id) }}"
                        class="btn btn-sm btn-primary">Edit</a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="11" class="text-center">No items found.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="mt-4">
            {{ $items->links() }}
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
