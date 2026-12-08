@extends('layouts.layoutMaster')
@section('title', 'Terms & Conditions Master')
@section('content')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
  <div><h3 class="mb-1">Terms & Conditions Master</h3><p class="text-muted mb-0">Choose only the clauses required for each document.</p></div>
  <a href="{{ route('admin.term-conditions.create') }}" class="btn btn-primary"><i class="icon-base ti tabler-plus me-1"></i>Add Term</a>
</div>
@include('components.app-alerts')
<div class="card border-0 shadow-sm">
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead class="table-light"><tr><th>Order</th><th>Group</th><th>Title / Clause</th><th>Status</th><th class="text-end">Action</th></tr></thead>
    <tbody>@forelse($terms as $term)<tr>
      <td>{{ $term->sort_order }}</td><td><span class="badge bg-label-primary">{{ $term->group_name }}</span></td>
      <td><strong>{{ $term->title }}</strong><div class="text-muted small">{{ $term->content }}</div></td>
      <td><span class="badge bg-label-{{ $term->status ? 'success' : 'secondary' }}">{{ $term->status ? 'Active' : 'Hidden' }}</span></td>
      <td class="text-end"><a href="{{ route('admin.term-conditions.edit', $term) }}" class="btn btn-sm btn-label-primary">Edit</a>
        <form class="d-inline" method="POST" action="{{ route('admin.term-conditions.destroy', $term) }}" onsubmit="return confirm('Remove this term?')">@csrf @method('DELETE')<button class="btn btn-sm btn-label-danger">Delete</button></form></td>
    </tr>@empty<tr><td colspan="5" class="text-center py-5 text-muted">No terms found.</td></tr>@endforelse</tbody>
  </table></div><div class="card-footer">{{ $terms->links() }}</div>
</div>
@endsection
