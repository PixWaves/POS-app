@extends('layouts.layoutMaster')

@section('title', 'Users')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
      <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4">
        <div>
          <h4 class="card-title mb-1">Users</h4>
          <p class="text-muted mb-0">Manage business users, roles, and branch wise access.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
          <i class="icon-base ti tabler-plus me-1"></i> Create User
        </a>
      </div>

      <div class="card-body">
        @if (session('success'))
          <div class="alert alert-success alert-dismissible" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        @endif

        @if (session('error'))
          <div class="alert alert-danger alert-dismissible" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        @endif

        <div class="table-responsive text-nowrap">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>User</th>
                <th>Contact</th>
                <th>Role</th>
                <th>Default Branch</th>
                <th>Branch Access</th>
                <th>Login Access</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($users as $user)
                <tr>
                  <td>{{ $user->id }}</td>

                  <td>
                    <div class="d-flex flex-column">
                      <span class="fw-medium text-heading">{{ $user->name }}</span>
                      <small class="text-muted d-block">{{ $user->employee_code ?: 'No employee code' }} · {{ $user->designation ?: 'Designation not set' }}</small>
                      <small class="text-muted">{{ $user->username ?: '-' }}</small>
                    </div>
                  </td>

                  <td>
                    <div class="d-flex flex-column">
                      <span>{{ $user->email ?: '-' }}</span>
                      <small class="text-muted">{{ $user->phone ?: '-' }}</small>
                    </div>
                  </td>

                  <td>
                    @php $roles = $user->getRoleNames(); @endphp
                    @if ($roles->count())
                      @foreach ($roles as $role)
                        <span class="badge bg-label-primary me-1">{{ $role }}</span>
                      @endforeach
                    @else
                      <span class="badge bg-label-secondary">No Role</span>
                    @endif
                  </td>

                  <td>
                    {{ optional($user->defaultBranch)->name ?: '-' }}
                  </td>

                  <td style="min-width: 220px;">
                    @forelse($user->branches as $branch)
                      <span class="badge bg-label-info me-1 mb-1">
                        {{ $branch->name }}
                        @if ((bool) $branch->pivot->is_primary)
                          (Primary)
                        @endif
                      </span>
                    @empty
                      <span class="text-muted">All branch / Not assigned</span>
                    @endforelse
                  </td>

                  <td>
                    @if ($user->can_login)
                      <span class="badge bg-label-success">Enabled</span>
                    @else
                      <span class="badge bg-label-warning">Disabled</span>
                    @endif
                  </td>

                  <td>
                    @if ($user->status)
                      <span class="badge bg-label-success">Active</span>
                    @else
                      <span class="badge bg-label-danger">Inactive</span>
                    @endif
                  </td>

                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="{{ route('admin.users.edit', $user->id) }}"
                        class="btn btn-sm btn-icon btn-text-secondary rounded-pill">
                        <i class="icon-base ti tabler-edit icon-md"></i>
                      </a>

                      <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST"
                        onsubmit="return confirm('Delete this user?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-icon btn-text-danger rounded-pill">
                          <i class="icon-base ti tabler-trash icon-md"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="text-center text-muted py-4">No users found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if (method_exists($users, 'links'))
          <div class="mt-4 d-flex justify-content-end">
            {{ $users->links() }}
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection
