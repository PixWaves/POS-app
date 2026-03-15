@extends('layouts.layoutMaster')

@section('content')
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
    <h2>Businesses</h2>
    <a href="{{ route('super-admin.businesses.create') }}">Create Business</a>
  </div>

  <table border="1" width="100%" cellpadding="10" cellspacing="0">
    <thead>
      <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Code</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      @forelse($businesses as $business)
        <tr>
          <td>{{ $business->id }}</td>
          <td>{{ $business->name }}</td>
          <td>{{ $business->code }}</td>
          <td>{{ $business->email }}</td>
          <td>{{ $business->phone }}</td>
          <td>{{ $business->status ? 'Active' : 'Inactive' }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="6">No businesses found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <div style="margin-top:20px;">
    {{ $businesses->links() }}
  </div>
@endsection
