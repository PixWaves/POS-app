@extends('layouts.layoutMaster')

@section('title', 'Branches')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
      <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
          <h4 class="card-title mb-1">Branches</h4>
          <p class="text-muted mb-0">Create and manage showroom, warehouse, and branch locations.</p>
        </div>

        <a href="{{ route('admin.branches.create') }}" class="btn btn-primary">
          <i class="icon-base ti tabler-plus me-1"></i> Add Branch
        </a>
      </div>

      <div class="card-body">
        @if (session('success'))
          <div class="alert alert-success alert-dismissible" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        @endif

        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Code</th>
                <th>Type</th>
                <th>City</th>
                <th>Contact</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($branches as $branch)
                <tr>
                  <td>{{ $branch->id }}</td>
                  <td class="fw-medium">{{ $branch->name }}</td>
                  <td>{{ $branch->code ?: '-' }}</td>
                  <td>
                    <span class="badge bg-label-info">{{ ucfirst($branch->branch_type) }}</span>
                  </td>
                  <td>{{ $branch->city ?: '-' }}</td>
                  <td>
                    <div>{{ $branch->contact_person ?: '-' }}</div>
                    <small class="text-muted">{{ $branch->phone ?: '-' }}</small>
                  </td>
                  <td>
                    @if ($branch->status)
                      <span class="badge bg-label-success">Active</span>
                    @else
                      <span class="badge bg-label-danger">Inactive</span>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="{{ route('admin.branches.show', $branch->id) }}"
                        class="btn btn-sm btn-icon btn-text-primary rounded-pill">
                        <i class="icon-base ti tabler-eye"></i>
                      </a>
                      <a href="{{ route('admin.branches.edit', $branch->id) }}"
                        class="btn btn-sm btn-icon btn-text-secondary rounded-pill">
                        <i class="icon-base ti tabler-edit"></i>
                      </a>

                      <form method="POST" action="{{ route('admin.branches.destroy', $branch->id) }}"
                        onsubmit="return confirm('Delete this branch?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-icon btn-text-danger rounded-pill">
                          <i class="icon-base ti tabler-trash"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center text-muted py-4">No branches found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="mt-4 d-flex justify-content-end">
          {{ $branches->links() }}
        </div>
      </div>
    </div>
  </div>
@endsection
