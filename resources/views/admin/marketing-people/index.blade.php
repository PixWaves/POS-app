@extends('layouts/layoutMaster')

@section('title', 'Marketing People')

@section('content')
  <div class="row g-4">
    <div class="col-12">@include('components.app-alerts')</div>
    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <h4 class="mb-1">Marketing Person Management</h4>
            <p class="text-muted mb-0">Manage invoice assignees and their active status.</p>
          </div>
          <a href="{{ route('admin.marketing-people.create') }}" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i> Add Marketing Person
          </a>
        </div>
        <div class="card-body border-bottom">
          <form method="GET" class="row g-3">
            <div class="col-md-8">
              <input type="search" name="search" class="form-control" value="{{ request('search') }}"
                placeholder="Search name, mobile, email, ID, or team">
            </div>
            <div class="col-md-2">
              <select name="status" class="form-select">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
              </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
              <button class="btn btn-primary" type="submit">Search</button>
              <a class="btn btn-label-secondary" href="{{ route('admin.marketing-people.index') }}">Reset</a>
            </div>
          </form>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Name / ID</th><th>Contact</th><th>Team</th><th>Joining Date</th><th>Invoices</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
              @forelse ($people as $person)
                <tr>
                  <td><a class="fw-semibold" href="{{ route('admin.marketing-people.show', $person) }}">{{ $person->name }}</a><div class="small text-muted">{{ $person->employee_id }}</div></td>
                  <td>{{ $person->mobile }}<div class="small text-muted">{{ $person->email ?: '-' }}</div></td>
                  <td>{{ $person->team ?: '-' }}</td>
                  <td>{{ optional($person->joining_date)->format('d-m-Y') ?: '-' }}</td>
                  <td>{{ number_format($person->invoices_count) }}</td>
                  <td><span class="badge bg-label-{{ $person->status ? 'success' : 'secondary' }}">{{ $person->status ? 'Active' : 'Inactive' }}</span></td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-icon btn-label-primary" title="Edit" href="{{ route('admin.marketing-people.edit', $person) }}"><i class="icon-base ti tabler-edit"></i></a>
                    <form method="POST" action="{{ route('admin.marketing-people.toggle-status', $person) }}" class="d-inline">@csrf @method('PATCH')<button class="btn btn-sm btn-icon btn-label-warning" title="Toggle status"><i class="icon-base ti tabler-switch"></i></button></form>
                    <form method="POST" action="{{ route('admin.marketing-people.destroy', $person) }}" class="d-inline" onsubmit="return confirm('Delete this marketing person?')">@csrf @method('DELETE')<button class="btn btn-sm btn-icon btn-label-danger" title="Delete"><i class="icon-base ti tabler-trash"></i></button></form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-5">No marketing people found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($people->hasPages())<div class="card-body border-top">{{ $people->links() }}</div>@endif
      </div>
    </div>
  </div>
@endsection
