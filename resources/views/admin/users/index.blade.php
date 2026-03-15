@extends('layouts.layoutmaster')

@section('content')
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
    <h2>Users</h2>
    <a href="{{ route('admin.users.create') }}">Create User</a>
  </div>

  <table border="1" width="100%" cellpadding="10" cellspacing="0">
    <thead>
      <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Username</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Role</th>
        <th>Login Access</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      @forelse($users as $user)
        <tr>
          <td>{{ $user->id }}</td>
          <td>{{ $user->name }}</td>
          <td>{{ $user->username }}</td>
          <td>{{ $user->email }}</td>
          <td>{{ $user->phone }}</td>
          <td>{{ $user->getRoleNames()->implode(', ') }}</td>
          <td>{{ $user->can_login ? 'Yes' : 'No' }}</td>
          <td>{{ $user->status ? 'Active' : 'Inactive' }}</td>
          <td>
            <a href="{{ route('admin.users.edit', $user->id) }}">Edit</a>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="9">No users found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <div style="margin-top:20px;">
    {{ $users->links() }}
  </div>
@endsection
